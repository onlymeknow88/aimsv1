import React from 'react';

export default function OtpDigitInput({ digits, hasError, inputRefs, onChange, onKeyDown, onPaste }) {
    return (
        <div className="flex justify-center gap-2 sm:gap-2.5">
            {digits.map((digit, index) => (
                <input
                    key={index}
                    ref={(el) => {
                        inputRefs.current[index] = el;
                    }}
                    type="text"
                    inputMode="numeric"
                    autoComplete="one-time-code"
                    maxLength={1}
                    value={digit}
                    autoFocus={index === 0}
                    onChange={(e) => onChange(index, e.target.value)}
                    onKeyDown={(e) => onKeyDown(index, e)}
                    onPaste={onPaste}
                    aria-label={`Digit ${index + 1}`}
                    className={`w-11 h-14 sm:w-12 sm:h-14 text-center text-xl font-extrabold rounded-xl border outline-none transition-colors duration-150 ${
                        hasError
                            ? 'bg-red-950/30 border-red-500 text-white focus:ring-2 focus:ring-red-500'
                            : digit
                                ? 'bg-blue-950/40 border-blue-500 text-white focus:ring-2 focus:ring-blue-500'
                                : 'bg-gray-800/80 border-gray-700 text-white focus:border-blue-500 focus:ring-2 focus:ring-blue-500'
                    }`}
                />
            ))}
        </div>
    );
}
