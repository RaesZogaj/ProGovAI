// Chatbot Frontend Controller - e-Kosova Proaktive

$(document).ready(function() {
    // Generate/Inject Chatbot HTML Elements into Body if not already present
    injectChatbotHTML();

    const $trigger = $('#chatbotTrigger');
    const $window = $('#chatbotWindow');
    const $closeBtn = $('#chatbotClose');
    const $body = $('#chatbotBody');
    const $input = $('#chatbotInput');
    const $sendBtn = $('#chatbotSend');
    const $suggestions = $('#chatbotSuggestions');


    // Toggle Chat Window
    $trigger.on('click', function() {
        $window.toggleClass('active');
        $trigger.find('.chatbot-badge').fadeOut(); // Hide alert badge once clicked
        
        if ($window.hasClass('active')) {
            $input.focus();
            // Scroll to bottom
            scrollToBottom();
            
            // If body is empty, load welcome message or history
            if ($body.children('.chatbot-message').length === 0) {
                loadChatHistory();
            }
        }
    });

    // Close Chat Window
    $closeBtn.on('click', function() {
        $window.removeClass('active');
    });


    // Send message on click
    $sendBtn.on('click', function() {
        sendMessage();
    });

    // Send message on Enter
    $input.on('keypress', function(e) {
        if (e.which === 13) {
            sendMessage();
        }
    });

    // Click suggestion chips
    $(document).on('click', '.chatbot-suggestion-chip', function() {
        const queryText = $(this).text();
        sendMessage(queryText);
    });

    // Handle standard message sending
    function sendMessage(text = '') {
        const query = text ? text.trim() : $input.val().trim();
        if (!query) return;

        // Clear input
        if (!text) {
            $input.val('');
        }

        // Add user message to UI
        appendMessage('user', query);
        saveMessageToHistory('user', query);
        scrollToBottom();

        // Clear suggestions list temporary
        $suggestions.empty();

        // Show typing indicator
        showTypingIndicator();

        // Get chat history to pass to backend for context
        const history = JSON.parse(sessionStorage.getItem('chatbotHistory')) || [];
        // Keep the last 10 messages of history to avoid sending too much context
        const recentHistory = history.slice(-10);

        // Send AJAX request to PHP backend
        $.ajax({
            url: '/junction4/api/chatbot.php',
            type: 'POST',
            contentType: 'application/json',
            data: JSON.stringify({ 
                message: query,
                history: recentHistory
            }),
            success: function(response) {
                hideTypingIndicator();
                
                if (response.success) {
                    // Append bot reply
                    appendMessage('bot', response.reply, response.action_button);
                    saveMessageToHistory('bot', response.reply, response.action_button);
                    
                    // Display new suggestions
                    renderSuggestions(response.suggestions);

                } else {
                    const errMsg = "Më vjen keq, diçka shkoi keq gjatë përpunimit të kërkesës.";
                    appendMessage('bot', errMsg);
                    saveMessageToHistory('bot', errMsg);
                }
                scrollToBottom();
            },
            error: function() {
                hideTypingIndicator();
                const errMsg = "Lidhja me serverin dështoi. Kontrolloni rrjetin tuaj.";
                appendMessage('bot', errMsg);
                saveMessageToHistory('bot', errMsg);
                scrollToBottom();
            }
        });
    }

    // Append a message bubble to the chat body
    function appendMessage(sender, text, actionButton = null) {
        // Parse simple markdown syntax (bolding and bullet lists) into HTML
        let htmlText = text
            .replace(/\n/g, '<br>')
            .replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>')
            .replace(/\*(.*?)\*/g, '<em>$1</em>')
            .replace(/•\s(.*?)(<br>|$)/g, '<li>$1</li>');
        
        // Wrap <li> elements inside <ul> if present
        if (htmlText.includes('<li>')) {
            // Find consecutive <li> elements and wrap them
            htmlText = htmlText.replace(/(<li>.*?<\/li>)+/g, '<ul>$&</ul>');
        }

        let actionHtml = '';
        if (actionButton && actionButton.text && actionButton.url) {
            actionHtml = `<a href="${actionButton.url}" target="_blank" class="chatbot-action-btn">
                            <i class="fa-solid fa-square-arrow-up-right"></i> ${actionButton.text}
                          </a>`;
        }

        const msgHtml = `
            <div class="chatbot-message ${sender}">
                <div>${htmlText}</div>
                ${actionHtml}
            </div>
        `;
        $body.append(msgHtml);
    }

    // Suggestions chip rendering
    function renderSuggestions(list) {
        $suggestions.empty();
        if (list && list.length > 0) {
            list.forEach(item => {
                $suggestions.append(`<span class="chatbot-suggestion-chip">${item}</span>`);
            });
        }
    }

    // Scroll to the bottom of the message container
    function scrollToBottom() {
        $body.scrollTop($body[0].scrollHeight);
    }

    // Show Typing animation dots
    function showTypingIndicator() {
        if ($('#chatbotTyping').length === 0) {
            const typingHtml = `
                <div id="chatbotTyping" class="chatbot-message bot" style="width: 60px; padding: 6px 12px;">
                    <div class="typing-indicator">
                        <div class="typing-dot"></div>
                        <div class="typing-dot"></div>
                        <div class="typing-dot"></div>
                    </div>
                </div>
            `;
            $body.append(typingHtml);
            scrollToBottom();
        }
    }

    // Hide Typing animation dots
    function hideTypingIndicator() {
        $('#chatbotTyping').remove();
    }



    // Session History storage management
    function saveMessageToHistory(sender, text, actionButton = null) {
        let history = JSON.parse(sessionStorage.getItem('chatbotHistory')) || [];
        history.push({ sender, text, actionButton });
        sessionStorage.setItem('chatbotHistory', JSON.stringify(history));
    }

    function loadChatHistory() {
        let history = JSON.parse(sessionStorage.getItem('chatbotHistory'));
        
        if (history && history.length > 0) {
            history.forEach(msg => {
                appendMessage(msg.sender, msg.text, msg.actionButton);
            });
            // Re-render suggestions from last bot message or defaults
            const lastBot = history.filter(h => h.sender === 'bot').pop();
            if (lastBot && lastBot.text.includes("Mirëseerdhët") || lastBot && lastBot.text.includes("Përshëndetje")) {
                renderDefaultSuggestions();
            } else {
                renderDefaultSuggestions();
            }
        } else {
            // First time load - Say initial greeting
            const isUserLoggedIn = $('#chatbotUserMode').length > 0;
            const userName = $('#chatbotUserMode').attr('data-user-name') || '';
            
            let greeting = "";
            let initialSuggestions = [];
            
            if (isUserLoggedIn) {
                greeting = `Përshëndetje **${userName}**! Unë jam asistentja juaj virtuale e-Kosova Proaktive. Këtu mund të më pyesni për datat e skadimit të dokumenteve tuaja, hapat e ardhshëm apo njoftimet e marra nga databaza.`;
                initialSuggestions = ["Cilat dokumente i kam?", "Kur më skadon Letërnjoftimi?", "A kam ndonjë njoftim?", "Hapat e ardhshëm"];
            } else {
                greeting = "Mirëseerdhët në **e-Kosova Proaktive**! Unë jam asistentja juaj virtuale për t'ju dhënë informata bazike mbi letërnjoftimin, pasaportën, apo pensionimin.\n\n*Për të kontrolluar statusin e llogarisë suaj personale ose dokumentet reale, ju lutem kyçuni në portal.*";
                initialSuggestions = ["Si të kyçem?", "Sa kushton pasaporta?", "Sa kushton letërnjoftimi?", "Pensionimi"];
            }
            
            appendMessage('bot', greeting);
            saveMessageToHistory('bot', greeting);
            renderSuggestions(initialSuggestions);
        }
        scrollToBottom();
    }

    function renderDefaultSuggestions() {
        const isUserLoggedIn = $('#chatbotUserMode').length > 0;
        if (isUserLoggedIn) {
            renderSuggestions(["Cilat dokumente i kam?", "Kur më skadon Letërnjoftimi?", "A kam ndonjë njoftim?", "Hapat e ardhshëm"]);
        } else {
            renderSuggestions(["Si të kyçem?", "Sa kushton pasaporta?", "Sa kushton letërnjoftimi?", "Pensionimi"]);
        }
    }

    // Check emergencies to flash the badge on the trigger button
    function checkEmergenciesForBadge() {
        const isUserLoggedIn = $('#chatbotUserMode').length > 0;
        if (!isUserLoggedIn) return; // Only trigger for logged in users in their municipality
        
        $.ajax({
            url: '/junction4/api/check-emergencies.php',
            type: 'GET',
            success: function(response) {
                if (response.success && response.alarms && response.alarms.length > 0) {
                    // Show emergency alert badge on chatbot trigger
                    if ($('#chatbotTrigger .chatbot-badge').length === 0) {
                        $('#chatbotTrigger').append('<span class="chatbot-badge"></span>');
                    } else {
                        $('#chatbotTrigger .chatbot-badge').fadeIn();
                    }
                }
            }
        });
    }

    // Check for alarms immediately on load, then every 45 seconds
    setTimeout(checkEmergenciesForBadge, 2000);
    setInterval(checkEmergenciesForBadge, 45000);

    // Injects chatbot wrapper HTML to the bottom of the body
    function injectChatbotHTML() {
        if ($('#chatbotTrigger').length > 0) return; // Already present
        
        const isUserLoggedIn = $('#chatbotUserModeInfo').length > 0 || (typeof window.sessionUserId !== 'undefined') || false;
        
        // Let's scrape username or logged in status directly from header.php if possible
        // We will insert a hidden indicator div in header/footer to pass user status
        let userModeIndicator = '';
        
        // Look for the user name in the top menu
        const userNameText = $('.text-xs.font-extrabold.text-white').first().text() || '';
        const hasLogOutLink = $('a[href*="logout.php"]').length > 0;
        
        if (hasLogOutLink && userNameText) {
            userModeIndicator = `<div id="chatbotUserMode" class="hidden" data-user-name="${userNameText}"></div>`;
        }

        const isUserClass = hasLogOutLink ? 'Qytetar i Kyçur' : 'Vizitor';
        const subtitleIcon = hasLogOutLink ? '<i class="fa-solid fa-shield-halved"></i>' : '<i class="fa-solid fa-circle-info"></i>';

        const chatbotHTML = `
            ${userModeIndicator}
            <!-- Trigger Button -->
            <button id="chatbotTrigger" class="chatbot-trigger" title="Hap Chatbotin e-Kosova">
                <i class="fa-solid fa-comments"></i>
            </button>

            <!-- Chatbot Window -->
            <div id="chatbotWindow" class="chatbot-window">
                <!-- Header -->
                <div class="chatbot-header">
                    <div class="chatbot-brand">
                        <div class="chatbot-avatar">
                            <i class="fa-solid fa-robot"></i>
                            <span class="chatbot-status-dot"></span>
                        </div>
                        <div class="chatbot-title-group">
                            <h4>Asistenti e-Kosova</h4>
                            <p class="chatbot-subtitle">${subtitleIcon} ${isUserClass}</p>
                        </div>
                    </div>
                    <div class="chatbot-header-actions">
                        <button id="chatbotClose" class="chatbot-btn-close" title="Mbyll">
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                    </div>
                </div>

                <!-- Messages -->
                <div id="chatbotBody" class="chatbot-body"></div>

                <!-- Suggestions -->
                <div id="chatbotSuggestions" class="chatbot-suggestions-container"></div>

                <!-- Footer (Input Area) -->
                <div class="chatbot-footer">
                    <div class="chatbot-input-wrapper">
                        <input type="text" id="chatbotInput" class="chatbot-input" placeholder="Pyet diçka këtu..." autocomplete="off">
                    </div>
                    <button id="chatbotSend" class="chatbot-btn-send">
                        <i class="fa-solid fa-paper-plane"></i>
                    </button>
                </div>
            </div>
        `;
        
        $('body').append(chatbotHTML);
    }
});
