<?php
header('Content-Type: application/json; charset=utf-8');
include_once '../config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Get the user request JSON payload
$input = json_decode(file_get_contents('php://input'), true);
$message = isset($input['message']) ? trim($input['message']) : '';
$history = isset($input['history']) ? $input['history'] : [];

if (empty($message)) {
    echo json_encode(['success' => false, 'message' => 'Mesazhi nuk mund të jetë i zbrazët.']);
    exit;
}

$is_logged_in = isset($_SESSION['user_id']);
$user_id = $is_logged_in ? $_SESSION['user_id'] : null;

// Normalize message for keyword matching and backup fallback
$message_lower = mb_strtolower($message, 'UTF-8');

function clean_string($str) {
    $str = str_replace(['?', '!', '.', ',', '(', ')', '-', '_', '/', '\\'], ' ', $str);
    return preg_replace('/\s+/', ' ', trim($str));
}

$clean_msg = clean_string($message_lower);
$tokens = explode(' ', $clean_msg);

// -------------------------------------------------------------
// FETCH CONTEXT FROM DATABASE (IF LOGGED IN)
// -------------------------------------------------------------
$user_info = null;
$documents = [];
$notifications = [];
$active_events = [];
$children = [];

if ($is_logged_in) {
    try {
        // Fetch User profile
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $user_info = $stmt->fetch();

        // Fetch User Documents
        $stmtDocs = $pdo->prepare("SELECT * FROM user_documents WHERE user_id = ?");
        $stmtDocs->execute([$user_id]);
        $documents = $stmtDocs->fetchAll();

        // Fetch User Notifications
        $stmtNotif = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY sent_at DESC LIMIT 5");
        $stmtNotif->execute([$user_id]);
        $notifications = $stmtNotif->fetchAll();

        // Fetch User Active Life Events and Action Steps
        $stmtEvents = $pdo->prepare("
            SELECT ce.id as citizen_event_id, ce.status as event_status, 
                   le.title as event_title, le.description as event_desc, le.id as event_id
            FROM citizen_events ce
            JOIN life_events le ON ce.event_id = le.id
            WHERE ce.user_id = ? AND ce.status != 'completed'
        ");
        $stmtEvents->execute([$user_id]);
        $active_events = $stmtEvents->fetchAll();

        // Fetch Children
        $stmtChildren = $pdo->prepare("SELECT * FROM users WHERE parent_id = ?");
        $stmtChildren->execute([$user_id]);
        $children = $stmtChildren->fetchAll();

    } catch (PDOException $e) {
        // Continue silently if database error occurs
    }
}

// -------------------------------------------------------------
// CONSTRUCT SYSTEM PROMPT WITH SYSTEM KNOWLEDGE AND USER DATABASE CONTEXT
// -------------------------------------------------------------
$user_context_str = "";
if ($is_logged_in && $user_info) {
    $user_context_str .= "SHTETASI I KYÇUR AKTUAL NË KËTË LLOGARI:\n";
    $user_context_str .= "- Emri i plotë: " . $user_info['full_name'] . "\n";
    $user_context_str .= "- Numri Personal (RKS): " . $user_info['personal_number'] . "\n";
    $user_context_str .= "- Data e Lindjes: " . $user_info['birth_date'] . "\n";
    $user_context_str .= "- Gjinia: " . $user_info['gender'] . "\n";
    $user_context_str .= "- Komuna: " . $user_info['municipality'] . "\n";
    $user_context_str .= "- E-mail: " . $user_info['email'] . "\n";
    $user_context_str .= "- Numri i Telefonit: " . $user_info['phone'] . "\n";
    $user_context_str .= "- Roli: " . $user_info['role'] . "\n";
    if (!empty($user_info['business_name'])) {
        $user_context_str .= "- Biznesi i regjistruar në emër të tij: " . $user_info['business_name'] . " (Data e regjistrimit: " . $user_info['business_registration_date'] . ")\n";
    }

    // Documents
    if (!empty($documents)) {
        $user_context_str .= "\nDOKUMENTET E SHTETASIT NË DATABAZË (ME DATA SKADIMI DHE NUMRA):\n";
        foreach ($documents as $doc) {
            $user_context_str .= "- Emri: " . $doc['document_name'] . " (lloji: " . $doc['document_type'] . ")\n";
            $user_context_str .= "  • Numri i Dokumentit: " . $doc['document_number'] . "\n";
            $user_context_str .= "  • Data e Skadimit: " . $doc['expiry_date'] . "\n";
            $user_context_str .= "  • Statusi: " . $doc['status'] . "\n";
            $user_context_str .= "  • Informata shtesë: " . $doc['additional_info'] . "\n";
        }
    } else {
        $user_context_str .= "\nNuk ka dokumente aktive ose të dhëna për dokumente në databazë për këtë shtetas.\n";
    }

    // Children
    if (!empty($children)) {
        $user_context_str .= "\nFËMIJËT NËN 18 VJEÇ TË LIDHUR ME KËTË PRIND:\n";
        foreach ($children as $child) {
            $user_context_str .= "- Emri: " . $child['full_name'] . " (Numri Personal: " . $child['personal_number'] . ", Lindur më: " . $child['birth_date'] . ")\n";
            // Get vaccines
            try {
                $stmtV = $pdo->prepare("SELECT * FROM user_documents WHERE user_id = ? AND document_type = 'vaksinim_femijes'");
                $stmtV->execute([$child['id']]);
                $vaccines = $stmtV->fetchAll();
                if (!empty($vaccines)) {
                    $user_context_str .= "  • Vaksinimet e kryera:\n";
                    foreach ($vaccines as $v) {
                        $user_context_str .= "    - " . $v['document_name'] . " (Kryer më: " . $v['expiry_date'] . " - " . $v['additional_info'] . ")\n";
                    }
                }
            } catch (PDOException $ex) {}
        }
    }

    // Active checklists / events
    if (!empty($active_events)) {
        $user_context_str .= "\nCHECKLISTE / NGJARJET JETËSORE DHE UDHËZUESIT AKTIVË NË PANEL:\n";
        foreach ($active_events as $event) {
            $user_context_str .= "- Titulli: " . $event['event_title'] . "\n";
            $user_context_str .= "  Udhëzuesi: " . $event['event_desc'] . "\n";
            // Get steps
            try {
                $stmtSteps = $pdo->prepare("
                    SELECT cs.status as step_status, as.title as step_title, 
                           as.description as step_desc, as.responsible_institution
                    FROM citizen_steps cs
                    JOIN action_steps `as` ON cs.step_id = as.id
                    WHERE cs.citizen_event_id = ?
                    ORDER BY as.step_order ASC
                ");
                $stmtSteps->execute([$event['citizen_event_id']]);
                $steps = $stmtSteps->fetchAll();
                foreach ($steps as $st) {
                    $status_label = ($st['step_status'] === 'completed') ? "Kryer" : "Në pritje";
                    $user_context_str .= "  • Hapi [" . $status_label . "]: " . $st['step_title'] . " (Detajet: " . $st['step_desc'] . ", Përgjegjës: " . $st['responsible_institution'] . ")\n";
                }
            } catch (PDOException $ex) {}
        }
    }

    // Notifications
    if (!empty($notifications)) {
        $user_context_str .= "\nNJOFTIMET DHE ALARMET E FUNDIT QË I KANË SHKUAR SHTETASIT:\n";
        foreach ($notifications as $n) {
            $clean_n_msg = preg_replace('/\[auto_alert:[^\]]+\]/', '', $n['message']);
            $clean_n_msg = str_replace(['[green]', '[yellow]', '[red]', '[red_flash]'], '', $clean_n_msg);
            $user_context_str .= "- [" . $n['sent_at'] . "] " . $n['title'] . ": " . trim($clean_n_msg) . "\n";
        }
    }
} else {
    $user_context_str .= "SHTETASI AKTUAL: Nuk është i kyçur (Mysafir/Visitor).\nJu lutem informojeni të kyçet në portal duke përdorur butonin e verdhë 'Kyçu në Portal' për të parë detajet dhe të dhënat e tij zyrtare.\n";
}

// -------------------------------------------------------------
// SYSTEM INSTRUCTIONS AND KNOWLEDGE BASE
// -------------------------------------------------------------
$system_prompt = "Ti je asistentja virtuale e portalit shtetëror 'e-Kosova Proaktive', e trajnuar për të ndihmuar qytetarët e Republikës së Kosovës me shërbimet e tyre administrative, dokumentet personale dhe ngjarjet jetësore.

RRETH PORTALIT:
'e-Kosova Proaktive' është një platformë parashikuese shtetërore. Ajo skanon databazën dhe dërgon njoftime automatike (30 ditë para - gjelbër, 15 ditë - verdhë, 7 ditë - kuqe, 1 ditë - kuqe flashing) për skadimin e dokumenteve, si dhe gjeneron udhëzues të plotë (Checklist) kur ndodhin ngjarje jetësore (si mbushja e moshës 18 vjeç, diplomimi, skadimi i dokumentit, lindja e fëmijës, apo afrimi i pensionit).

RREGULLAT E SHËRBIMEVE SHTETËRORE (e-Kosova):
1. Letërnjoftimi: Aplikimi standard 10 EUR, aplikimi i shpejtë (72h) 100 EUR. Për pensionistët (mbi 65 vjeç) është falas. Rinovimi zgjat 7-10 ditë pune fizikisht në ARC.
2. Pasaporta: Aplikimi standard 30 EUR, i shpejtë 80 EUR. Për fëmijët 0-3 vjeç është 10 EUR, fëmijët 3-18 vjeç është 15 EUR. Pensionistët 15 EUR.
3. Patentë Shoferi (Leja e vozitjes): Kushton 15 EUR, kërkon vizitë mjekësore paraprake.
4. Regjistrimi i automjetit: Kërkon sigurim të automjetit, taksë rrugore komunale dhe kontroll teknik. Cikli është 1-vjeçar.
5. Pensionimi: Mosha e pensionimit është 65 vjet. Kërkohet llogari bankare aktive dhe letërnjoftim valid. Mundësia e tërheqjes së Trustit Pensional (100%).
6. Lindja e Fëmijës: Lejon aplikimin për shtesat e fëmijëve shtetërore (20 EUR/muaj) në e-Kosova.
7. Regjistrimi i Biznesit: ARBK (regjistrimi fillestar falas), pasuar nga marrja e numrit fiskal në ATK brenda 15 ditëve, hapja e llogarisë bankare komerciale dhe instalimi i arkës fiskale.

TË DHËNAT REAL-TIME NGA DATABAZA E LLOGARISË SË KËTIJ USERI:
{$user_context_str}

RREGULLAT E FORMATIMIT TË PËRGJIGJES (DETYRUESE):
1. Përgjigju VETËM në gjuhën shqipe. Bëhu e sjellshme, profesionale, dhe shumë mbështetëse.
2. Përdor Markdown të pastër për të formatuar përgjigjen (përdor ** për tekst të trashë dhe lista me pika ose numra për pika të ndryshme).
3. Përgjigju gjithmonë duke u bazuar në të dhënat reale të databazës së userit të kyçur nëse pyetja ka të bëjë me të dhënat e tij (p.sh. skadimi i letërnjoftimit, numri personal, datëlindja, njoftimet ose fëmijët e tij).
4. DETYRIMISHT duhet të kthesh përgjigjen në formatin e mëposhtëm JSON (response_format JSON):
{
  \"reply\": \"Përgjigjja jote në shqip këtu...\",
  \"suggestions\": [\"Sugjerimi 1\", \"Sugjerimi 2\", \"Sugjerimi 3\"],
  \"action_button\": {
    \"text\": \"Teksti i butonit (psh: Rinovo Pasaportën)\",
    \"url\": \"URL e veprimit ( relative si 'citizen/dashboard.php' ose absolute )\"
  } // ose null nëse nuk ka buton të përshtatshëm
}
Mos shto asnjë karakter tjetër ose kllapa rreth JSON-it, as block markdown si ```json ... ```. Vetëm kthe strukturen e pastër JSON.";

// -------------------------------------------------------------
// CALL OPENAI GPT API
// -------------------------------------------------------------
$openai_key = getenv('OPENAI_API_KEY') ?: $_ENV['OPENAI_API_KEY'] ?? '';

$messages = [];
$messages[] = ['role' => 'system', 'content' => $system_prompt];

// Add conversation history for context
if (!empty($history)) {
    foreach ($history as $h) {
        $role = ($h['sender'] === 'user') ? 'user' : 'assistant';
        $messages[] = ['role' => $role, 'content' => $h['text']];
    }
}

// Add user message
$messages[] = ['role' => 'user', 'content' => $message];

$ch = curl_init('https://api.openai.com/v1/chat/completions');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Authorization: Bearer ' . $openai_key
]);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
    'model' => 'gpt-4o-mini',
    'messages' => $messages,
    'response_format' => ['type' => 'json_object'],
    'temperature' => 0.7
]));
curl_setopt($ch, CURLOPT_TIMEOUT, 10); // Timeout after 10 seconds

$response_raw = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

$decoded_response = null;

if ($http_code === 200 && !empty($response_raw)) {
    $res_json = json_decode($response_raw, true);
    if (isset($res_json['choices'][0]['message']['content'])) {
        $content = trim($res_json['choices'][0]['message']['content']);
        $decoded_response = json_decode($content, true);
    }
}

// -------------------------------------------------------------
// FALLBACK TO RULE-BASED MATCHING IN CASE OF API FAILS
// -------------------------------------------------------------
if ($decoded_response === null || !isset($decoded_response['reply'])) {
    // If OpenAI API fails, execute fallback rule-based responder
    $decoded_response = getLocalFallbackResponse(
        $clean_msg,
        $tokens,
        $is_logged_in,
        $user_info,
        $documents,
        $notifications,
        $active_events,
        $children,
        $message
    );
}

// Output final response
echo json_encode([
    'success' => true,
    'reply' => $decoded_response['reply'],
    'suggestions' => isset($decoded_response['suggestions']) ? $decoded_response['suggestions'] : [],
    'action_button' => isset($decoded_response['action_button']) ? $decoded_response['action_button'] : null
]);
exit;


/**
 * Local Rule-Based Keyword Matcher (Fallback)
 */
function getLocalFallbackResponse($clean_msg, $tokens, $is_logged_in, $user_info, $documents, $notifications, $active_events, $children, $original_message) {
    $reply = "";
    $suggestions = [];
    $action_button = null;

    // Greetings
    $greetings = ['përshëndetje', 'pershendetje', 'tung', 'tungjatjeta', 'hi', 'hello', 'helo', 'o', 'mirmenga', 'mirmëngjes', 'mirëdita', 'mirdita', 'mirmrama', 'mbrëmje'];
    $thanks = ['faleminderit', 'flm', 'tflm', 'shumë faleminderit', 'shume faleminderit', 'faleminders'];
    $bye = ['mirupafshim', 'tung', 'ditën e mirë', 'diten e mire', 'natën e mirë', 'naten e mire', 'ciao', 'kalofsh mirë'];

    // Helper functions
    $has_keywords = function($tokens, $keywords) {
        foreach ($keywords as $kw) {
            if (in_array($kw, $tokens)) return true;
        }
        return false;
    };
    
    $contains_any = function($msg, $phrases) {
        foreach ($phrases as $phrase) {
            if (mb_strpos($msg, $phrase, 0, 'UTF-8') !== false) return true;
        }
        return false;
    };

    if ($has_keywords($tokens, $greetings)) {
        if ($is_logged_in && $user_info) {
            $reply = "Përshëndetje **" . htmlspecialchars($user_info['full_name']) . "**! Unë jam asistentja juaj virtuale e-Kosova Proaktive. Si mund t'ju ndihmoj sot me llogarinë tuaj shtetërore apo me dokumentet e mia?";
            $suggestions = ["Kur më skadon Letërnjoftimi?", "Cilat dokumente i kam?", "A kam ndonjë njoftim?", "Hapat e mi të ardhshëm"];
        } else {
            $reply = "Përshëndetje! Unë jam asistentja juaj virtuale e-Kosova Proaktive. Këtu mund të merrni informata bazike mbi dokumentet dhe procedurat shtetërore. Për të parë të dhënat tuaja personale të siguruara nga databaza, ju lutem kyçuni në portal.";
            $suggestions = ["Si të kyçem?", "Sa kushton pasaporta?", "Sa kushton letërnjoftimi?", "Mosha e pensionimit"];
        }
    } 
    elseif ($has_keywords($tokens, $thanks)) {
        $reply = "Ju lutem! Jam gjithmonë këtu për t'ju shërbyer dhe lehtësuar procedurat tuaja administrative. A keni ndonjë pyetje tjetër?";
        if ($is_logged_in) {
            $suggestions = ["Cilat dokumente i kam?", "Planin e hapave"];
        } else {
            $suggestions = ["Si të kyçem?", "Rinovimi i pasaportës"];
        }
    }
    elseif ($has_keywords($tokens, $bye)) {
        $reply = "Ditën e mirë dhe mirupafshim! Mos harroni se sistemi ynë proaktiv do t'ju njoftojë automatikisht me email dhe SMS për çdo skadim të dokumenteve tuaja.";
    }

    // Profile queries
    elseif ($is_logged_in && $contains_any($clean_msg, ['kush jam', 'emri im', 'numri im personal', 'cili është numri im', 'kur kam lindur', 'data e lindjes', 'komuna ime', 'telefoni im', 'detajet e mia', 'profili im', 'llogaria ime'])) {
        if ($user_info) {
            $reply = "Sipas të dhënave zyrtare në databazë për profilin tuaj:\n\n" .
                     "• **Emri i plotë:** " . htmlspecialchars($user_info['full_name']) . "\n" .
                     "• **Numri Personal:** " . htmlspecialchars($user_info['personal_number']) . "\n" .
                     "• **Data e Lindjes:** " . formatDateAl($user_info['birth_date']) . "\n" .
                     "• **Komuna:** " . htmlspecialchars($user_info['municipality']) . "\n" .
                     "• **Telefoni:** " . htmlspecialchars($user_info['phone']) . "\n" .
                     "• **E-mail:** " . htmlspecialchars($user_info['email']) . "\n" .
                     "• **Roli:** " . getRoleLabel($user_info['role']);
            if (!empty($user_info['business_name'])) {
                $reply .= "\n• **Biznesi i Regjistruar:** " . htmlspecialchars($user_info['business_name']) . " (Nga: " . formatDateAl($user_info['business_registration_date']) . ")";
            }
        } else {
            $reply = "Më vjen keq, nuk arrita të gjej të dhënat e profilit tuaj në databazë.";
        }
        $suggestions = ["Cilat dokumente i kam?", "A kam ndonjë njoftim?"];
    }

    // Documents list
    elseif ($is_logged_in && $contains_any($clean_msg, ['cilat dokumente', 'tregom dokumentet', 'dokumentet e mia', 'çfarë dokumente kam', 'lista e dokumenteve', 'doket e mia'])) {
        if (empty($documents)) {
            $reply = "Nuk keni ndonjë dokument të regjistruar në sistem për momentin.";
        } else {
            $reply = "Këtu janë dokumentet tuaja të regjistruara në sistem dhe statusi i tyre:\n\n";
            foreach ($documents as $doc) {
                $expiry_formatted = formatDateAl($doc['expiry_date']);
                $days_left = intval(round((strtotime($doc['expiry_date']) - time()) / 86400));
                $days_text = ($days_left > 0) ? "edhe {$days_left} ditë" : "ka skaduar";
                $status_color = ($days_left > 30) ? "🟢" : (($days_left <= 30 && $days_left > 7) ? "🟡" : "🔴");
                
                $reply .= "{$status_color} **" . htmlspecialchars($doc['document_name']) . "**\n" .
                          "   • Numri: " . htmlspecialchars($doc['document_number']) . "\n" .
                          "   • Skadimi: " . $expiry_formatted . " ({$days_text})\n" .
                          "   • Informacion: " . htmlspecialchars($doc['additional_info']) . "\n\n";
            }
            $reply .= "*Shënim: Ngjyrat tregojnë rrezikun e skadimit (E Rregullt 🟢, Skadon Së Shpejti 🟡, Urgjente 🔴).*";
        }
        $suggestions = ["Kur më skadon Letërnjoftimi?", "A kam ndonjë njoftim?"];
    }

    // Specific Document
    elseif ($is_logged_in && $contains_any($clean_msg, ['letërnjoftim', 'leternjoftim', 'letenjoftim', 'pasaport', 'leje e vozitjes', 'leja e kerrit', 'patentë shofer', 'patente shofer', 'regjistrim i kerrit', 'regjistrimi i kerrit', 'regjistrimi i automjetit'])) {
        $doc_type = '';
        $doc_label = '';
        
        if ($contains_any($clean_msg, ['letërnjoftim', 'leternjoftim', 'letenjoftim'])) {
            $doc_type = 'leternjoftimi';
            $doc_label = 'Letërnjoftimit RKS';
        } elseif ($contains_any($clean_msg, ['pasaport'])) {
            $doc_type = 'pasaporta';
            $doc_label = 'Pasaportës Biometrike RKS';
        } elseif ($contains_any($clean_msg, ['leje e vozitjes', 'leja e kerrit', 'patentë shofer', 'patente shofer'])) {
            $doc_type = 'leja_kerrit';
            $doc_label = 'Lejes së Vozitjes';
        } elseif ($contains_any($clean_msg, ['regjistrim i kerrit', 'regjistrimi i kerrit', 'regjistrimi i automjetit'])) {
            $doc_type = 'regjistrimi_kerrit';
            $doc_label = 'Regjistrimit të Automjetit';
        }
        
        $found_doc = null;
        foreach ($documents as $doc) {
            if ($doc['document_type'] === $doc_type) {
                $found_doc = $doc;
                break;
            }
        }
        
        if ($found_doc) {
            $expiry_formatted = formatDateAl($found_doc['expiry_date']);
            $days_left = intval(round((strtotime($found_doc['expiry_date']) - time()) / 86400));
            
            if ($days_left > 30) {
                $reply = "Dokumenti juaj **" . htmlspecialchars($found_doc['document_name']) . "** është plotësisht i rregullt. 🟢\n\n" .
                         "• **Numri:** " . htmlspecialchars($found_doc['document_number']) . "\n" .
                         "• **Skadon më:** " . $expiry_formatted . " (Edhe {$days_left} ditë vlefshmëri).\n" .
                         "• **Detaje:** " . htmlspecialchars($found_doc['additional_info']);
            } elseif ($days_left <= 30 && $days_left > 15) {
                $reply = "Kujdes! Dokumenti juaj **" . htmlspecialchars($found_doc['document_name']) . "** skadon së shpejti (brenda 30 ditëve). 🟡\n\n" .
                         "• **Numri:** " . htmlspecialchars($found_doc['document_number']) . "\n" .
                         "• **Skadon më:** " . $expiry_formatted . " (Edhe {$days_left} ditë).\n" .
                         "Sugjerohet të bëni pagesën e taksës dhe të filloni procedurat e rinovimit.";
                $action_button = [
                    'text' => 'Procedo për Rinovim',
                    'url' => ($doc_type === 'leternjoftimi') ? 'https://ekosova.rks-gov.net/Service/1' : (($doc_type === 'pasaporta') ? 'https://ekosova.rks-gov.net/Service/2' : 'https://ekosova.rks-gov.net/')
                ];
            } elseif ($days_left <= 15 && $days_left > 0) {
                $reply = "VËMENDJE E SHTUAR! Dokumenti juaj **" . htmlspecialchars($found_doc['document_name']) . "** është afër skadimit! 🔴\n\n" .
                         "• **Numri:** " . htmlspecialchars($found_doc['document_number']) . "\n" .
                         "• **Skadon më:** " . $expiry_formatted . " (Edhe {$days_left} ditë të mbetura).\n" .
                         "Ju lutemi veproni menjëherë për të shmangur gjobat apo pamundësinë për të kryer shërbime administrative.";
                $action_button = [
                    'text' => 'Rinovo menjëherë',
                    'url' => ($doc_type === 'leternjoftimi') ? 'https://ekosova.rks-gov.net/Service/1' : (($doc_type === 'pasaporta') ? 'https://ekosova.rks-gov.net/Service/2' : 'https://ekosova.rks-gov.net/')
                ];
            } else {
                $reply = "RREZIK KRITIK! Dokumenti juaj **" . htmlspecialchars($found_doc['document_name']) . "** ka skaduar! ❌\n\n" .
                         "• **Numri:** " . htmlspecialchars($found_doc['document_number']) . "\n" .
                         "• **Ka skaduar më:** " . $expiry_formatted . " (Para " . abs($days_left) . " ditësh).\n" .
                         "Procedurat e aplikimit duhet të fillojnë urgjentisht.";
                $action_button = [
                    'text' => 'Apliko Urgjent',
                    'url' => ($doc_type === 'leternjoftimi') ? 'https://ekosova.rks-gov.net/Service/1' : (($doc_type === 'pasaporta') ? 'https://ekosova.rks-gov.net/Service/2' : 'https://ekosova.rks-gov.net/')
                ];
            }
        } else {
            $reply = "Nuk kam gjetur ndonjë dokument të regjistruar për *" . htmlspecialchars($doc_label) . "* në llogarinë tuaj.\n\n" .
                     "Nëse sapo e keni marrë apo keni plotësuar kushtet (psh. keni mbushur 18 vjet), ju sugjerojmë të aplikoni online në e-Kosova.";
        }
        $suggestions = ["Cilat dokumente i kam?", "A kam ndonjë njoftim?"];
    }

    // Checklist / Steps
    elseif ($is_logged_in && $contains_any($clean_msg, ['çfarë hapa', 'hapat e mi', 'çfarë duhet të bëj', 'plani im', 'detyrat', 'aktivitetet', 'hapat e ardhshëm', 'checklist', 'hapat', 'ngjarje'])) {
        if (empty($active_events)) {
            $reply = "Ju nuk keni ndonjë Ngjarje Jetësore aktive në këtë moment.";
        } else {
            $reply = "Sistemi ka detektuar ngjarjet e mëposhtme jetësore që kërkojnë hapat tuaj administrativë:\n\n";
            foreach ($active_events as $event) {
                $reply .= "⚠️ **" . htmlspecialchars($event['event_title']) . "**\n" .
                          "   *Udhëzuesi:* " . htmlspecialchars($event['event_desc']) . "\n\n";
            }
        }
        $suggestions = ["Njoftimet e mia", "Cilat dokumente i kam?"];
    }

    // Default basic answers
    elseif ($contains_any($clean_msg, ['sa kushton pasaporta', 'pagesa pasaport', 'pasaporta standarde', 'cmimi pasaport'])) {
        $reply = "Pasaporta biometrike për të rritur kushton **30 EUR** (aplikim standard) ose **80 EUR** (aplikim i shpejtë, brenda 72 orëve). Fëmijët 0-3 vjeç paguajnë 10 EUR, fëmijët 3-18 vjeç paguajnë 15 EUR dhe pensionistët paguajnë 15 EUR.";
        $suggestions = ["Sa kushton letërnjoftimi?", "Mosha e pensionimit"];
    }
    elseif ($contains_any($clean_msg, ['sa kushton letërnjoftimi', 'leternjoftimi pagesa', 'cmimi leternjoftimit'])) {
        $reply = "Letërnjoftimi i Republikës së Kosovës kushton **10 EUR** për aplikim standard dhe **100 EUR** për aplikim të shpejtë (brenda 72 orëve). Për pensionistët mbi 65 vjeç, aplikimi është **FALAS**.";
        $suggestions = ["Sa kushton pasaporta?", "Mosha e pensionimit"];
    }
    elseif ($contains_any($clean_msg, ['pensionimi', 'pensioni', 'mosha 65', 'pensionist'])) {
        $reply = "Pensioni bazë i moshës në Kosovë fitohet me mbushjen e **moshës 65 vjeç**. Kërkohet Letërnjoftimi i Kosovës valid dhe xhirollogaria bankare aktive.";
        $suggestions = ["Sa kushton letërnjoftimi?", "Hapja e biznesit"];
    }
    else {
        // Simple fallback
        $reply = "Më vjen keq, nuk arrita të gjej ndonjë informacion për pyetjen tuaj në databazë. Provoni të pyesni për letërnjoftimin, pasaportën, njoftimet tuaja ose profilin tuaj.";
        if ($is_logged_in) {
            $suggestions = ["Cilat dokumente i kam?", "A kam ndonjë njoftim?"];
        } else {
            $suggestions = ["Si të kyçem?", "Sa kushton pasaporta?"];
        }
    }

    return [
        'reply' => $reply,
        'suggestions' => $suggestions,
        'action_button' => $action_button
    ];
}
?>
