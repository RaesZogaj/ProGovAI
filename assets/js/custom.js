// Accessibility and Custom Interactions for e-Kosova Proaktive

$(document).ready(function() {
    // Load accessibility settings from localStorage
    initAccessibilitySettings();

    // Toggle Simplified Mode (Elderly Mode)
    $('#toggleSimplified').on('click', function() {
        $('body').toggleClass('simplified-mode');
        const isSimplified = $('body').hasClass('simplified-mode');
        localStorage.setItem('simplifiedMode', isSimplified);
        updateButtons();
        
        // Announce change
        if (isSimplified) {
            speakText("U aktivizua mënyra e thjeshtëzuar. Shkronjat janë zmadhuar për lexim më të lehtë.");
        } else {
            speakText("U çaktivizua mënyra e thjeshtëzuar.");
        }
    });

    // Toggle High Contrast Mode
    $('#toggleContrast').on('click', function() {
        $('body').toggleClass('high-contrast');
        const isHighContrast = $('body').hasClass('high-contrast');
        localStorage.setItem('highContrastMode', isHighContrast);
        updateButtons();

        if (isHighContrast) {
            speakText("U aktivizua kontrasti i lartë.");
        } else {
            speakText("U çaktivizua kontrasti i lartë.");
        }
    });

    // Text-To-Speech button click
    $(document).on('click', '.btn-tts', function(e) {
        e.preventDefault();
        const targetId = $(this).attr('data-target');
        const textToRead = $('#' + targetId).text() || $(this).attr('data-text');
        if (textToRead) {
            speakText(textToRead);
        }
    });

    // Stop speaking when user logs out or leaves page
    $(window).on('beforeunload', function() {
        if (window.speechSynthesis) {
            window.speechSynthesis.cancel();
        }
    });
});

/**
 * Initialize accessibility settings on page load
 */
function initAccessibilitySettings() {
    const isSimplified = localStorage.getItem('simplifiedMode') === 'true';
    const isHighContrast = localStorage.getItem('highContrastMode') === 'true';

    if (isSimplified) {
        $('body').addClass('simplified-mode');
    }
    if (isHighContrast) {
        $('body').addClass('high-contrast');
    }
    
    updateButtons();
}

/**
 * Update UI checkboxes or labels based on state
 */
function updateButtons() {
    const isSimplified = $('body').hasClass('simplified-mode');
    const isHighContrast = $('body').hasClass('high-contrast');

    // Update simplified toggle checkbox if it exists
    if ($('#simplifiedCheckbox').length) {
        $('#simplifiedCheckbox').prop('checked', isSimplified);
    }
    
    // Update contrast toggle checkbox if it exists
    if ($('#contrastCheckbox').length) {
        $('#contrastCheckbox').prop('checked', isHighContrast);
    }

    // Toggle button texts or classes dynamically if needed
    if (isSimplified) {
        $('#toggleSimplifiedText').text('Çaktivizo Pamjen e Thjeshtuar');
    } else {
        $('#toggleSimplifiedText').text('Aktivizo Pamjen e Thjeshtuar (Për Moshën e Vjetër)');
    }

    if (isHighContrast) {
        $('#toggleContrastText').text('Pamja Normale');
    } else {
        $('#toggleContrastText').text('Kontrast i Lartë');
    }
}

/**
 * Text-to-Speech Engine
 */
function speakText(text) {
    if (!window.speechSynthesis) {
        console.warn('Speech synthesis is not supported in this browser.');
        return;
    }

    // Cancel current speaking
    window.speechSynthesis.cancel();

    // Create utterance
    const cleanText = text.trim().replace(/\s+/g, ' ');
    const utterance = new SpeechSynthesisUtterance(cleanText);
    
    // Try to set Albanian voice if available, otherwise it falls back to standard
    // Some browsers support sq-AL natively or Google voices.
    utterance.lang = 'sq-AL';
    
    // Adjust rate and pitch for elderly citizens (slightly slower rate)
    const isSimplified = $('body').hasClass('simplified-mode');
    utterance.rate = isSimplified ? 0.85 : 0.95;
    utterance.pitch = 1.0;

    window.speechSynthesis.speak(utterance);
}
