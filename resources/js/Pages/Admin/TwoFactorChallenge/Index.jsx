import React from 'react';
import { Head } from '@inertiajs/react';
import { KeyRound, Loader2, Mail, RefreshCw, ShieldCheck } from 'lucide-react';
import { useAdminTwoFactor } from './Hooks/useAdminTwoFactor';
import OtpDigitInput from './Partials/OtpDigitInput';

export default function Index({ otpSent: initialOtpSent, email }) {
    const {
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
    } = useAdminTwoFactor({ initialOtpSent });

    return (
        <div className="min-h-screen flex items-center justify-center bg-[#0a0a0c] font-sans antialiased p-4 sm:p-6">
            <Head title="Verifikasi 2FA Backoffice" />

            <div className="w-full max-w-md bg-gray-900 border border-gray-800 rounded-2xl p-6 sm:p-8 shadow-2xl shadow-black/80">
                <div className="text-center mb-6">
                    <div className="w-12 h-12 rounded-2xl bg-blue-600/20 border border-blue-500/30 text-blue-400 flex items-center justify-center mx-auto mb-3">
                        <ShieldCheck size={24} />
                    </div>
                    <h2 className="text-gray-100 text-lg sm:text-xl font-extrabold tracking-wide">
                        Verifikasi Dua Langkah
                    </h2>
                    <p className="text-gray-400 text-xs mt-1.5">
                        {`Masukkan kode OTP 6 digit yang dikirim ke ${email}.`}
                    </p>
                </div>

                {(otpSent || flash.otp_sent) && (
                    <div className="mb-4 text-xs text-emerald-400 bg-emerald-950/40 border border-emerald-800/50 p-2.5 rounded-lg flex items-center gap-2 justify-center">
                        <Mail size={14} />
                        <span>Kode OTP telah dikirim ke email Anda.</span>
                    </div>
                )}

                <form onSubmit={handleSubmit} className="space-y-4">
                    <OtpDigitInput
                        digits={digits}
                        hasError={Boolean(errors?.code)}
                        inputRefs={inputRefs}
                        onChange={handleDigitChange}
                        onKeyDown={handleKeyDown}
                        onPaste={handlePaste}
                    />

                    {errors?.code && (
                        <p className="text-center text-xs text-red-400">{errors.code}</p>
                    )}

                    <button
                        type="submit"
                        disabled={loading || code.length < 6}
                        className="w-full py-3.5 px-4 bg-blue-600 hover:bg-blue-700 active:scale-[0.99] text-white rounded-xl text-xs sm:text-sm font-bold shadow-lg shadow-blue-600/30 disabled:opacity-50 disabled:cursor-not-allowed transition-all duration-200 flex items-center justify-center gap-2"
                    >
                        {loading ? (
                            <>
                                <Loader2 size={18} className="animate-spin" />
                                <span>Memverifikasi...</span>
                            </>
                        ) : (
                            <>
                                <KeyRound size={16} />
                                <span>VERIFIKASI</span>
                            </>
                        )}
                    </button>
                </form>

                <div className="text-center mt-4 space-y-1.5">
                    {errors?.resend && (
                        <p className="text-xs text-red-400">{errors.resend}</p>
                    )}
                    {countdown > 0 ? (
                        <p className="text-xs text-gray-400">
                            Kirim ulang dalam <strong className="text-gray-200">{countdown}s</strong>
                        </p>
                    ) : (
                        <button
                            type="button"
                            onClick={handleSendOtp}
                            className="text-xs text-blue-400 hover:text-blue-300 font-semibold inline-flex items-center gap-1.5 transition-colors"
                        >
                            <RefreshCw size={13} />
                            <span>Kirim Ulang Kode OTP</span>
                        </button>
                    )}
                </div>

                <div className="text-center mt-6 pt-4 border-t border-gray-800/60">
                    <a
                        href="/admin/login"
                        className="text-gray-400 hover:text-white text-xs font-medium transition-colors"
                    >
                        ← Kembali ke Login Backoffice
                    </a>
                </div>
            </div>
        </div>
    );
}
