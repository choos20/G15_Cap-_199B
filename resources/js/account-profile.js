import '../css/account-profile.css';

(() => {
    const root = document.querySelector('[data-account-profile]');
    const modal = document.querySelector('[data-account-modal]');
    if (!root || !modal) return;

    const chip = root.querySelector('[data-account-chip]');
    const popover = root.querySelector('[data-account-popover]');
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const mobileRequestUrl = modal.dataset.mobileRequestUrl || '/account/mobile-number/request';
    const mobileVerifyUrl = modal.dataset.mobileVerifyUrl || '/account/mobile-number/verify';
    const photoInput = modal.querySelector('[data-account-photo-input]');
    const avatarView = modal.querySelector('[data-account-avatar-view]');
    const photoView = modal.querySelector('[data-account-photo-view]');
    const photoRemove = modal.querySelector('[data-account-photo-remove]');
    const photoSave = modal.querySelector('[data-account-photo-save]');
    const photoCancel = modal.querySelector('[data-account-photo-cancel]');
    const photoSaveRow = modal.querySelector('[data-account-photo-save-row]');
    const photoError = modal.querySelector('[data-account-photo-error]');
    const mobileFlow = modal.querySelector('[data-account-mobile-flow]');
    const mobileInput = modal.querySelector('[data-account-mobile-input]');
    const mobilePassword = modal.querySelector('[data-account-mobile-password]');
    const mobileError = modal.querySelector('[data-account-mobile-error]');
    const otpError = modal.querySelector('[data-account-otp-error]');
    const otpDigits = Array.from(modal.querySelectorAll('[data-account-otp-digit]'));
    const mobileDisplay = modal.querySelector('[data-account-mobile-display]');
    const mobileStatus = modal.querySelector('[data-account-mobile-status]');
    const mobileUnverified = modal.querySelector('[data-account-mobile-unverified]');
    const mobileStart = modal.querySelector('[data-account-mobile-start]');
    const mobileSend = modal.querySelector('[data-account-mobile-send]');
    const mobileVerify = modal.querySelector('[data-account-mobile-verify]');
    const mobileResend = modal.querySelector('[data-account-mobile-resend]');
    const mobileBack = modal.querySelector('[data-account-mobile-back]');
    const mobileDone = modal.querySelector('[data-account-mobile-done]');
    const mobileMasked = modal.querySelector('[data-account-mobile-masked]');
    const mobileCountdown = modal.querySelector('[data-account-mobile-countdown]');
    const mobileSuccessText = modal.querySelector('[data-account-mobile-success]');
    const mobileSuccessInline = modal.querySelector('[data-account-mobile-success-inline]');
    const mobileSteps = Array.from(modal.querySelectorAll('[data-account-mobile-step]'));

    const allowedPhotoTypes = new Set(['image/jpeg', 'image/png', 'image/webp']);
    const maxPhotoBytes = 2 * 1024 * 1024;
    let popoverCloseTimer = null;
    let lastFocused = null;
    let pendingPhotoUrl = null;
    let savedPhotoUrl = photoView?.dataset.profilePhotoUrl || '';
    let pendingMobile = '';
    let pendingPassword = '';
    let countdownTimer = null;

    const setText = (element, value) => {
        if (element) element.textContent = value || '';
    };

    const jsonResponse = async (response) => {
        let data = {};
        try { data = await response.json(); } catch { /* The server may return an empty response for a transport error. */ }
        if (!response.ok) {
            const error = new Error(data.message || 'Something went wrong. Please try again.');
            error.data = data;
            error.status = response.status;
            throw error;
        }
        return data;
    };

    const request = (url, options = {}) => fetch(url, {
        ...options,
        headers: {
            Accept: 'application/json',
            'X-CSRF-TOKEN': csrf,
            ...(options.headers || {}),
        },
    }).then(jsonResponse);

    const updateAvatars = (url) => {
        document.querySelectorAll('[data-account-avatar]').forEach((avatar) => {
            let image = avatar.querySelector('[data-account-avatar-image]');
            const initials = avatar.querySelector('[data-account-avatar-initials]');
            if (url) {
                if (!image) {
                    image = document.createElement('img');
                    image.alt = '';
                    image.dataset.accountAvatarImage = '';
                    avatar.prepend(image);
                }
                image.src = url;
                image.hidden = false;
                if (initials) initials.hidden = true;
            } else {
                if (image) image.hidden = true;
                if (initials) initials.hidden = false;
            }
        });
    };

    const syncPhotoActions = (url) => {
        if (avatarView) {
            avatarView.dataset.profilePhotoUrl = url || '';
        }
        if (photoView) {
            photoView.hidden = !url;
            photoView.dataset.profilePhotoUrl = url || '';
        }
        if (photoRemove) photoRemove.hidden = !url;
    };

    const setPhotoError = (message) => setText(photoError, message);

    const clearPendingPhoto = () => {
        if (pendingPhotoUrl) URL.revokeObjectURL(pendingPhotoUrl);
        pendingPhotoUrl = null;
        if (photoInput) photoInput.value = '';
        updateAvatars(savedPhotoUrl);
        syncPhotoActions(savedPhotoUrl);
        if (photoSaveRow) photoSaveRow.hidden = true;
    };

    const openPopover = () => {
        if (popoverCloseTimer) clearTimeout(popoverCloseTimer);
        if (popover.hidden) popover.hidden = false;
        requestAnimationFrame(() => {
            popover.classList.add('is-open');
            popover.querySelector('[role="menuitem"]')?.focus();
        });
        chip?.setAttribute('aria-expanded', 'true');
    };

    const closePopover = () => {
        if (popover.hidden) return;
        popover.classList.remove('is-open');
        chip?.setAttribute('aria-expanded', 'false');
        popoverCloseTimer = window.setTimeout(() => {
            if (!popover.classList.contains('is-open')) popover.hidden = true;
        }, 155);
    };

    popover.addEventListener('keydown', (event) => {
        const items = Array.from(popover.querySelectorAll('[role="menuitem"]'))
            .filter((item) => !item.disabled && item.offsetParent !== null);
        const currentIndex = items.indexOf(document.activeElement);
        if (!items.length) return;

        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            const offset = event.key === 'ArrowDown' ? 1 : -1;
            items[(currentIndex + offset + items.length) % items.length].focus();
        } else if (event.key === 'Home') {
            event.preventDefault();
            items[0].focus();
        } else if (event.key === 'End') {
            event.preventDefault();
            items[items.length - 1].focus();
        }
    });

    chip?.addEventListener('click', () => {
        if (document.querySelector('.app-shell')?.classList.contains('is-sidebar-collapsed')) {
            document.querySelector('.app-shell')?.classList.remove('is-sidebar-collapsed');
            try { localStorage.setItem('projectlink.sidebar.collapsed', '0'); } catch { /* Optional preference. */ }
        }
        if (popover.hidden || !popover.classList.contains('is-open')) openPopover();
        else closePopover();
    });

    document.addEventListener('click', (event) => {
        if (!root.contains(event.target)) closePopover();
    });

    const openModal = (trigger = null) => {
        closePopover();
        lastFocused = trigger?.closest('[data-account-popover]') ? chip : (trigger || document.activeElement);
        if (!modal.open) modal.showModal();
        window.setTimeout(() => modal.querySelector('[data-account-close]')?.focus(), 0);
    };

    root.querySelectorAll('[data-account-open-modal]').forEach((button) => {
        button.addEventListener('click', () => openModal(button));
    });
    modal.querySelectorAll('[data-account-photo-input-open]').forEach((button) => {
        button.addEventListener('click', () => photoInput?.click());
    });
    modal.querySelector('[data-account-close]')?.addEventListener('click', () => modal.close());
    modal.addEventListener('click', (event) => {
        if (event.target === modal) modal.close();
    });
    modal.addEventListener('cancel', (event) => {
        event.preventDefault();
        modal.close();
    });
    modal.addEventListener('close', () => {
        clearPendingPhoto();
        setPhotoError('');
        pendingPassword = '';
        if (mobilePassword) mobilePassword.value = '';
        lastFocused?.focus?.();
        lastFocused = null;
    });
    modal.addEventListener('keydown', (event) => {
        if (event.key !== 'Tab') return;
        const focusable = Array.from(modal.querySelectorAll('button:not([hidden]), input:not([hidden]), [href]:not([hidden])'))
            .filter((element) => !element.disabled && element.offsetParent !== null);
        if (!focusable.length) return;
        const first = focusable[0];
        const last = focusable[focusable.length - 1];
        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !modal.open && !popover.hidden) {
            closePopover();
            chip?.focus();
        }
    });

    photoInput?.addEventListener('change', () => {
        const file = photoInput.files?.[0];
        setPhotoError('');
        if (!file) return;
        if (!allowedPhotoTypes.has(file.type)) {
            photoInput.value = '';
            setPhotoError('Choose a JPG, PNG, or WebP image.');
            return;
        }
        if (file.size > maxPhotoBytes) {
            photoInput.value = '';
            setPhotoError('The image must be 2 MB or smaller.');
            return;
        }
        if (pendingPhotoUrl) URL.revokeObjectURL(pendingPhotoUrl);
        pendingPhotoUrl = URL.createObjectURL(file);
        updateAvatars(pendingPhotoUrl);
        syncPhotoActions(pendingPhotoUrl);
        if (photoSaveRow) photoSaveRow.hidden = false;
    });

    photoCancel?.addEventListener('click', () => {
        clearPendingPhoto();
        setPhotoError('');
    });

    photoSave?.addEventListener('click', async () => {
        const file = photoInput?.files?.[0];
        if (!file) return;
        setPhotoError('');
        photoSave.disabled = true;
        try {
            const body = new FormData();
            body.append('profile_photo', file);
            const data = await request(photoSave.dataset.url || photoInput.dataset.url || '/account/profile-photo', {
                method: 'POST',
                body,
            });
            savedPhotoUrl = data.photo_url || '';
            if (pendingPhotoUrl) URL.revokeObjectURL(pendingPhotoUrl);
            pendingPhotoUrl = null;
            updateAvatars(savedPhotoUrl);
            syncPhotoActions(savedPhotoUrl);
            if (photoSaveRow) photoSaveRow.hidden = true;
            if (photoInput) photoInput.value = '';
        } catch (error) {
            setPhotoError(error.message);
        } finally {
            photoSave.disabled = false;
        }
    });

    photoRemove?.addEventListener('click', async () => {
        if (!savedPhotoUrl && !pendingPhotoUrl) return;
        setPhotoError('');
        photoRemove.disabled = true;
        try {
            await request(photoRemove.dataset.url || '/account/profile-photo', { method: 'DELETE' });
            savedPhotoUrl = '';
            clearPendingPhoto();
            updateAvatars('');
            syncPhotoActions('');
        } catch (error) {
            setPhotoError(error.message);
        } finally {
            photoRemove.disabled = false;
        }
    });

    const setMobileError = (message) => {
        setText(mobileError, message);
        setText(otpError, message);
    };

    const normalizeMobile = (input) => {
        const value = String(input || '').trim().replace(/[\s().-]+/g, '');
        if (/^9\d{9}$/.test(value)) return `+63${value}`;
        if (/^09\d{9}$/.test(value)) return `+63${value.slice(1)}`;
        if (/^\+639\d{9}$/.test(value)) return value;
        return null;
    };

    const displayMobile = (number) => `+63 ${number.slice(3, 6)} ${number.slice(6, 9)} ${number.slice(9)}`;
    const maskedMobile = (number) => `+63 ${number.slice(3, 6)} ••• ${number.slice(-4)}`;

    const showMobileStep = (name) => {
        mobileSteps.forEach((step) => { step.hidden = step.dataset.accountMobileStep !== name; });
    };

    const clearOtp = () => otpDigits.forEach((digit) => { digit.value = ''; });

    const startCountdown = (seconds) => {
        if (countdownTimer) clearInterval(countdownTimer);
        let remaining = Math.max(0, Number(seconds) || 0);
        const update = () => {
            if (remaining > 0) {
                setText(mobileCountdown, `Resend in ${remaining}s`);
                if (mobileResend) {
                    mobileResend.disabled = true;
                    mobileResend.textContent = `Resend in ${remaining}s`;
                }
            } else {
                setText(mobileCountdown, 'You can request a new code');
                if (mobileResend) {
                    mobileResend.disabled = false;
                    mobileResend.textContent = 'Resend code';
                }
                if (countdownTimer) clearInterval(countdownTimer);
            }
            remaining -= 1;
        };
        update();
        countdownTimer = window.setInterval(update, 1000);
    };

    const handleMobileError = (error) => {
        setMobileError(error.message);
        if (error.data?.retry_after) startCountdown(error.data.retry_after);
    };

    mobileStart?.addEventListener('click', () => {
        mobileFlow.hidden = false;
        mobileSuccessInline.textContent = '';
        setMobileError('');
        showMobileStep('input');
        mobileInput?.focus();
    });

    mobileSend?.addEventListener('click', async () => {
        const normalized = normalizeMobile(mobileInput?.value);
        const currentPassword = mobilePassword?.value || '';
        setMobileError('');
        if (!normalized) {
            setText(mobileError, 'Enter 10 digits starting with 9.');
            mobileInput?.focus();
            return;
        }
        if (!currentPassword.trim()) {
            setText(mobileError, 'Enter your current password to continue.');
            mobilePassword?.focus();
            return;
        }
        mobileSend.disabled = true;
        try {
            const data = await request(mobileRequestUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    mobile_number: normalized,
                    current_password: currentPassword,
                }),
            });
            pendingMobile = data.mobile_number || normalized;
            pendingPassword = currentPassword;
            setText(mobileMasked, data.masked_destination || data.masked_number || maskedMobile(pendingMobile));
            clearOtp();
            startCountdown(data.cooldown_seconds || 30);
            showMobileStep('otp');
            otpDigits[0]?.focus();
        } catch (error) {
            handleMobileError(error);
        } finally {
            mobileSend.disabled = false;
        }
    });

    const distributeOtp = (value, startIndex = 0) => {
        const digits = String(value || '').replace(/\D/g, '').slice(0, 6 - startIndex).split('');
        digits.forEach((digit, offset) => {
            if (otpDigits[startIndex + offset]) otpDigits[startIndex + offset].value = digit;
        });
        otpDigits[Math.min(startIndex + digits.length, otpDigits.length - 1)]?.focus();
    };

    otpDigits.forEach((digit, index) => {
        digit.addEventListener('input', () => {
            const value = digit.value.replace(/\D/g, '');
            digit.value = value.slice(-1);
            if (value.length > 1) distributeOtp(value, index);
            else if (value && otpDigits[index + 1]) otpDigits[index + 1].focus();
        });
        digit.addEventListener('keydown', (event) => {
            if (event.key === 'Backspace' && !digit.value && otpDigits[index - 1]) {
                otpDigits[index - 1].value = '';
                otpDigits[index - 1].focus();
            }
            if (event.key === 'ArrowLeft' && otpDigits[index - 1]) otpDigits[index - 1].focus();
            if (event.key === 'ArrowRight' && otpDigits[index + 1]) otpDigits[index + 1].focus();
        });
        digit.addEventListener('paste', (event) => {
            event.preventDefault();
            distributeOtp(event.clipboardData?.getData('text') || '', index);
        });
    });

    mobileVerify?.addEventListener('click', async () => {
        const code = otpDigits.map((digit) => digit.value).join('');
        setText(otpError, '');
        if (code.length !== 6) {
            setText(otpError, 'Enter all six digits of the code.');
            otpDigits.find((digit) => !digit.value)?.focus();
            return;
        }
        mobileVerify.disabled = true;
        try {
            const data = await request(mobileVerifyUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ otp: code }),
            });
            setText(mobileDisplay, data.display_number || displayMobile(data.mobile_number));
            const isVerified = Boolean(data.verified);
            if (mobileStatus) mobileStatus.hidden = !isVerified;
            if (mobileUnverified) mobileUnverified.hidden = isVerified;
            const successMsg = data.message || (isVerified
                ? 'Mobile number updated and verified.'
                : 'Contact number updated (unverified via SMS). A confirmation email has been sent.');
            setText(mobileSuccessText, successMsg);
            setText(mobileSuccessInline, successMsg);
            pendingPassword = '';
            if (mobilePassword) mobilePassword.value = '';
            showMobileStep('success');
        } catch (error) {
            handleMobileError(error);
        } finally {
            mobileVerify.disabled = false;
        }
    });

    mobileResend?.addEventListener('click', async () => {
        if (mobileResend.disabled || !pendingMobile || !pendingPassword) return;
        mobileResend.disabled = true;
        setText(otpError, '');
        try {
            const data = await request(mobileRequestUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    mobile_number: pendingMobile,
                    current_password: pendingPassword,
                }),
            });
            clearOtp();
            startCountdown(data.cooldown_seconds || 30);
            otpDigits[0]?.focus();
        } catch (error) {
            handleMobileError(error);
        }
    });

    mobileBack?.addEventListener('click', () => {
        setText(otpError, '');
        clearOtp();
        showMobileStep('input');
        mobileInput?.focus();
    });

    mobileDone?.addEventListener('click', () => {
        mobileFlow.hidden = true;
        setText(otpError, '');
    });
})();
