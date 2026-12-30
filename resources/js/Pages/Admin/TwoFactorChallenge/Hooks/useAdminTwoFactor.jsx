import { useEffect, useRef, useState } from 'react';
import { router, usePage } from '@inertiajs/react';

export function useAdminTwoFactor({ initialOtpSent }) {
    const [otpSent, setOtpSent] = useState(Boolean(initialOtpSent));
    const [countdown, setCountdown] = useState(initialOtpSent ? 60 : 0);
    const [digits, setDigits] = useState(['', '', '', '', '', '']);
    const [loading, setLoading] = useState(false);
    const inputRefs = useRef([]);
    const { errors } = usePage().props;
    const flash = usePage().props.flash ?? {};

    useEffect(() => {
        if (countdown <= 0) return;
        const timer = setInterval(() => setCountdown((c) => c - 1), 1000);
        return () => clearInterval(timer);
    }, [countdown]);

    const code = digits.join('');

    const submitCode = (value) => {
        setLoading(true);
        router.post('/admin/two-factor-challenge/otp', { code: value }, {
            preserveScroll: true,
            onError: () => {
                setDigits(['', '', '', '', '', '']);
                inputRefs.current[0]?.focus();
            },
            onFinish: () => setLoading(false),
        });
    };

    const handleDigitChange = (index, rawValue) => {
        const clean = rawValue.replace(/\D/g, '').slice(-1);
        const next = [...digits];
        next[index] = clean;
        setDigits(next);

        if (clean && index < 5) {
            inputRefs.current[index + 1]?.focus();
        }

        if (clean && index === 5) {
            const joined = next.join('');
            if (joined.length === 6) {
                submitCode(joined);
            }
        }
    };

    const handleKeyDown = (index, e) => {
        if (e.key === 'Backspace' && !digits[index] && index > 0) {
            inputRefs.current[index - 1]?.focus();
        }
        if (e.key === 'ArrowLeft' && index > 0) {
            inputRefs.current[index - 1]?.focus();
        }
        if (e.key === 'ArrowRight' && index < 5) {
            inputRefs.current[index + 1]?.focus();
        }
    };

    const handlePaste = (e) => {
        e.preventDefault();
        const pasted = e.clipboardData.getData('text').replace(/\D/g, '').slice(0, 6);
        if (pasted.length === 6) {
            setDigits(pasted.split(''));
            submitCode(pasted);
        }
    };

    const handleSubmit = (e) => {
        e.preventDefault();
        if (code.length === 6) {
            submitCode(code);
        }
    };

    const handleSendOtp = () => {
        router.post('/admin/two-factor-challenge/send-otp', {}, {
            preserveScroll: true,
            onSuccess: () => {
                setOtpSent(true);
                setCountdown(60);
            },
        });
    };

    return {
        otpSent,
        countdown,
        digits,
        code,
        loading,
        errors,
        flash,
        inputRefs,
        handleDigitChange,
        handleKeyDown,
        handlePaste,
        handleSubmit,
        handleSendOtp,
    };
}
