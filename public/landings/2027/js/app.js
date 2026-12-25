(function () {
    'use strict';

    var form = document.getElementById('promo-form');
    if (!form) {
        return;
    }

    var formCard = document.getElementById('promo-form-card');
    var successCard = document.getElementById('promo-success');
    var phoneInput = document.getElementById('phone');
    var phoneField = phoneInput.closest('.field');
    var phoneError = document.getElementById('phone-error');
    var consentInput = document.getElementById('consent');
    var consentWrap = consentInput.closest('.consent');
    var consentLabel = consentWrap.querySelector('.consent__label');
    var consentError = document.getElementById('consent-error');
    var submitButton = document.getElementById('promo-submit');
    var submitLabel = document.getElementById('promo-submit-label');
    var formStatus = document.getElementById('form-status');
    var successTitle = document.getElementById('success-title');
    var successKicker = document.getElementById('success-kicker');
    var successHint = document.getElementById('success-hint');
    var promoCodeEl = document.getElementById('promo-code');
    var copyButton = document.getElementById('copy-code');
    var copyLabel = document.getElementById('copy-code-label');
    var copyStatus = document.getElementById('copy-status');
    var confetti = document.getElementById('confetti');

    var csrfMeta = document.querySelector('meta[name="csrf-token"]');
    var csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';
    var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var isSubmitting = false;
    var isSuccess = false;
    var currentCode = '';
    var lastDigits = '';
    var copyResetTimer = null;
    var copyStatusTimer = null;
    var PROMO_USED_MESSAGE = 'Вы уже воспользовались предложением в рамках данной акции.';

    function localDigits(raw) {
        var digits = String(raw || '').replace(/\D/g, '');

        if (digits.length > 10) {
            if (digits.charAt(0) === '7' || digits.charAt(0) === '8') {
                digits = digits.slice(1);
            }
            digits = digits.slice(0, 10);
        } else if (/^\s*\+7/.test(String(raw || '')) && digits.charAt(0) === '7') {
            digits = digits.slice(1);
        }

        return digits.slice(0, 10);
    }

    function formatLocal(digits) {
        if (digits.length === 0) {
            return '';
        }

        var result = '(' + digits.slice(0, 3);
        if (digits.length >= 3) {
            result += ')';
        }
        if (digits.length > 3) {
            result += ' ' + digits.slice(3, 6);
        }
        if (digits.length > 6) {
            result += '-' + digits.slice(6, 8);
        }
        if (digits.length > 8) {
            result += '-' + digits.slice(8, 10);
        }

        return result;
    }

    function setError(container, errorElement, message, input) {
        container.classList.add('is-invalid');
        errorElement.textContent = message;
        errorElement.hidden = false;
        if (input) {
            input.setAttribute('aria-invalid', 'true');
        }
    }

    function clearError(container, errorElement, input) {
        container.classList.remove('is-invalid');
        errorElement.textContent = '';
        errorElement.hidden = true;
        if (input) {
            input.removeAttribute('aria-invalid');
        }
    }

    function clearStatus() {
        formStatus.textContent = '';
    }

    function setStatus(message) {
        formStatus.textContent = message;
    }

    function validatePhone() {
        var digits = localDigits(phoneInput.value);
        phoneInput.value = formatLocal(digits);
        lastDigits = digits;

        if (!/^[3489]\d{9}$/.test(digits)) {
            setError(
                phoneField,
                phoneError,
                'Введите корректный российский номер в формате +7 (999) 123-45-67.',
                phoneInput
            );
            return null;
        }

        clearError(phoneField, phoneError, phoneInput);
        return '+7' + digits;
    }

    function validateConsent() {
        if (!consentInput.checked) {
            setError(
                consentWrap,
                consentError,
                'Необходимо согласие на обработку персональных данных.',
                consentInput
            );
            return false;
        }

        clearError(consentWrap, consentError, consentInput);
        return true;
    }

    function setLoading(loading) {
        submitButton.disabled = loading;
        submitButton.classList.toggle('is-loading', loading);
        submitLabel.textContent = loading ? 'Получаем промокод…' : 'Получить промокод';
        form.setAttribute('aria-busy', loading ? 'true' : 'false');
    }

    phoneInput.addEventListener('input', function (event) {
        var digits = localDigits(phoneInput.value);

        // Браузер может «съесть» скобку или пробел вместо цифры. Если набор
        // цифр не изменился при удалении, удаляем последнюю цифру.
        if (
            event.inputType === 'deleteContentBackward'
            && digits === lastDigits
            && digits.length > 0
        ) {
            digits = digits.slice(0, -1);
        }

        lastDigits = digits;
        phoneInput.value = formatLocal(digits);

        if (phoneField.classList.contains('is-invalid')) {
            clearError(phoneField, phoneError, phoneInput);
        }
        clearStatus();
    });

    phoneInput.addEventListener('blur', function () {
        if (phoneInput.value !== '') {
            var digits = localDigits(phoneInput.value);
            phoneInput.value = formatLocal(digits);
            lastDigits = digits;
        }
    });

    consentInput.addEventListener('change', function () {
        if (consentWrap.classList.contains('is-invalid')) {
            clearError(consentWrap, consentError, consentInput);
        }
        clearStatus();
    });

    // Ссылки внутри подписи не должны переключать чекбокс.
    Array.prototype.forEach.call(consentLabel.querySelectorAll('a'), function (link) {
        link.addEventListener('click', function (event) {
            event.stopPropagation();
        });
    });

    form.addEventListener('submit', async function (event) {
        event.preventDefault();

        if (isSubmitting || isSuccess) {
            return;
        }

        clearStatus();

        var phone = validatePhone();
        var consentOk = validateConsent();

        if (phone === null) {
            phoneInput.focus();
        }

        if (!consentOk) {
            if (phone !== null) {
                consentInput.focus();
            }
        }

        if (phone === null || !consentOk) {
            return;
        }

        isSubmitting = true;
        setLoading(true);

        var controller = new AbortController();
        var timeoutId = window.setTimeout(function () {
            controller.abort();
        }, 15000);
        var succeeded = false;

        try {
            var response = await fetch(form.action, {
                method: 'POST',
                credentials: 'same-origin',
                signal: controller.signal,
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': csrfToken
                },
                body: JSON.stringify({
                    phone: phone,
                    consent: true
                })
            });

            var responseText = await response.text();
            var data = null;

            try {
                data = JSON.parse(responseText);
            } catch (parseError) {
                data = null;
            }

            if (!response.ok || !data || data.ok !== true) {
                var errors = (data && data.errors) || {};
                if (errors.phone) {
                    setError(phoneField, phoneError, errors.phone[0], phoneInput);
                    phoneInput.focus();
                } else if (errors.consent) {
                    setError(consentWrap, consentError, errors.consent[0], consentInput);
                    consentInput.focus();
                } else if (response.status === 429) {
                    setStatus('Слишком много запросов. Попробуйте позже.');
                } else if (response.status === 419) {
                    setStatus('Сессия устарела. Обновите страницу и попробуйте ещё раз.');
                } else {
                    setStatus('Не удалось получить промокод. Попробуйте ещё раз чуть позже.');
                }

                return;
            }

            if (data.used === true) {
                succeeded = true;
                showUsed(typeof data.message === 'string' && data.message !== ''
                    ? data.message
                    : PROMO_USED_MESSAGE);
                return;
            }

            if (typeof data.promoCode !== 'string' || !/^\d{6}$/.test(data.promoCode)) {
                setStatus('Не удалось получить промокод. Попробуйте ещё раз чуть позже.');
                return;
            }

            succeeded = true;
            isSuccess = true;
            showSuccess(data.promoCode);
        } catch (error) {
            if (error && error.name === 'AbortError') {
                setStatus('Сервер долго не отвечает. Проверьте подключение и попробуйте ещё раз.');
            } else {
                setStatus('Не удалось связаться с сервером. Проверьте подключение и попробуйте ещё раз.');
            }
        } finally {
            window.clearTimeout(timeoutId);

            if (!succeeded) {
                isSubmitting = false;
                setLoading(false);
            }
        }
    });

    function showSuccess(code) {
        currentCode = code;
        isSubmitting = false;
        promoCodeEl.textContent = code;
        formCard.hidden = true;
        successCard.hidden = false;
        isSuccess = true;

        successCard.focus({ preventScroll: true });
        successCard.scrollIntoView({
            behavior: reduceMotion ? 'auto' : 'smooth',
            block: 'center'
        });

        launchConfetti();
    }

    function showUsed(message) {
        currentCode = '';
        isSubmitting = false;
        isSuccess = true;

        successCard.classList.add('is-used');
        successKicker.textContent = 'Промокод уже использован';
        successTitle.textContent = message;
        promoCodeEl.hidden = true;
        copyButton.hidden = true;
        successHint.hidden = true;

        formCard.hidden = true;
        successCard.hidden = false;

        successCard.focus({ preventScroll: true });
        successCard.scrollIntoView({
            behavior: reduceMotion ? 'auto' : 'smooth',
            block: 'center'
        });
    }

    function launchConfetti() {
        if (!confetti || reduceMotion) {
            return;
        }

        confetti.replaceChildren();
        var colors = ['#f8e2ac', '#d4a655', '#b5483f', '#2d9674', '#fff8e8', '#cfae70'];

        for (var i = 0; i < 26; i++) {
            var piece = document.createElement('span');
            piece.style.setProperty('--x', (5 + Math.random() * 90).toFixed(2) + '%');
            piece.style.setProperty('--d', (Math.random() * 0.55).toFixed(2) + 's');
            piece.style.setProperty('--c', colors[i % colors.length]);
            piece.style.setProperty('--drift', Math.round((Math.random() - 0.5) * 150) + 'px');
            piece.style.setProperty('--turn', Math.round(240 + Math.random() * 600) + 'deg');
            piece.style.width = Math.round(5 + Math.random() * 5) + 'px';
            piece.style.height = Math.round(8 + Math.random() * 8) + 'px';
            piece.style.animationDuration = (1.9 + Math.random() * 0.9).toFixed(2) + 's';
            confetti.appendChild(piece);
        }

        window.setTimeout(function () {
            if (confetti) {
                confetti.replaceChildren();
            }
        }, 4200);
    }

    function fallbackCopy(text) {
        var helper = document.createElement('textarea');
        helper.value = text;
        helper.setAttribute('readonly', '');
        helper.setAttribute('aria-hidden', 'true');
        helper.className = 'copy-proxy';
        document.body.appendChild(helper);
        helper.focus();
        helper.select();
        helper.setSelectionRange(0, text.length);

        var copied = false;
        try {
            copied = document.execCommand('copy');
        } catch (error) {
            copied = false;
        }

        helper.remove();
        copyButton.focus({ preventScroll: true });

        return copied;
    }

    async function copyCode() {
        if (!currentCode) {
            return;
        }

        var copied = false;

        try {
            if (navigator.clipboard && window.isSecureContext) {
                await navigator.clipboard.writeText(currentCode);
                copied = true;
            }
        } catch (error) {
            copied = false;
        }

        if (!copied) {
            copied = fallbackCopy(currentCode);
        }

        window.clearTimeout(copyResetTimer);
        window.clearTimeout(copyStatusTimer);

        if (copied) {
            copyButton.classList.add('is-copied');
            copyLabel.textContent = 'Промокод скопирован';
            copyStatus.textContent = 'Промокод скопирован в буфер обмена.';

            copyResetTimer = window.setTimeout(function () {
                copyButton.classList.remove('is-copied');
                copyLabel.textContent = 'Скопировать промокод';
            }, 2600);

            copyStatusTimer = window.setTimeout(function () {
                copyStatus.textContent = '';
            }, 5000);
        } else {
            copyButton.classList.remove('is-copied');
            copyLabel.textContent = 'Скопировать промокод';
            copyStatus.textContent = 'Не удалось скопировать автоматически. Выделите промокод и скопируйте его вручную.';
        }
    }

    copyButton.addEventListener('click', copyCode);
})();
