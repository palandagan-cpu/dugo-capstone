let notificationAudioContext = null;

const unlockEvents = ['click', 'keydown', 'touchstart', 'pointerdown'];

function getNotificationAudioContext() {
    const AudioContext = window.AudioContext || window.webkitAudioContext;

    if (! AudioContext) {
        return null;
    }

    if (! notificationAudioContext) {
        notificationAudioContext = new AudioContext();
    }

    return notificationAudioContext;
}

export function unlockNotificationAudio() {
    const context = getNotificationAudioContext();

    if (context && context.state === 'suspended') {
        context.resume().then(() => {
            if (context.state === 'running') {
                removeNotificationAudioUnlockListeners();
            }
        }).catch(() => {});
        return;
    }

    if (context && context.state === 'running') {
        removeNotificationAudioUnlockListeners();
    }
}

export function addNotificationAudioUnlockListeners() {
    unlockEvents.forEach(eventName => {
        document.addEventListener(eventName, unlockNotificationAudio, { passive: true });
    });
}

function removeNotificationAudioUnlockListeners() {
    unlockEvents.forEach(eventName => {
        document.removeEventListener(eventName, unlockNotificationAudio);
    });
}

export function playNotificationSound() {
    try {
        const context = getNotificationAudioContext();

        if (! context) {
            return;
        }

        if (context.state === 'suspended') {
            context.resume().then(() => {
                if (context.state === 'running') {
                    playNotificationSound();
                }
            }).catch(() => {});

            return;
        }

        const gain = context.createGain();
        gain.gain.setValueAtTime(0.0001, context.currentTime);
        gain.gain.exponentialRampToValueAtTime(0.5, context.currentTime + 0.02);
        gain.gain.exponentialRampToValueAtTime(0.0001, context.currentTime + 0.7);
        gain.connect(context.destination);

        [660, 880, 1046].forEach((frequency, index) => {
            const oscillator = context.createOscillator();
            oscillator.type = 'sine';
            oscillator.frequency.setValueAtTime(frequency, context.currentTime + index * 0.09);
            oscillator.connect(gain);
            oscillator.start(context.currentTime + index * 0.09);
            oscillator.stop(context.currentTime + 0.18 + index * 0.09);
        });
    } catch (error) {
        // Browsers can block audio until the user interacts with the page.
    }
}
