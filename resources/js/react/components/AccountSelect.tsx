interface Props {
    label: string;
    name: string;
    // Nested ones are groups: { America: { 'America/Sao_Paulo': 'Sao Paulo' } }.
    options: Record<string, string | Record<string, string>>;
    placeholder: string;
    value: string | null;
    onChange: (value: string | null) => void;
    error?: string;
}

export default function AccountSelect({
    label,
    name,
    options,
    placeholder,
    value,
    onChange,
    error,
}: Props) {
    return (
        <div className="space-y-1.5">
            <label
                htmlFor={name}
                className="block text-sm font-medium text-zinc-700 dark:text-zinc-200"
            >
                {label}
            </label>

            <select
                id={name}
                name={name}
                value={value ?? ""}
                onChange={(event) =>
                    onChange(
                        event.target.value === "" ? null : event.target.value,
                    )
                }
                aria-invalid={error ? "true" : undefined}
                aria-describedby={error ? `${name}-error` : undefined}
                className={`block w-full rounded-md border bg-white px-3 py-2 text-sm text-zinc-900 shadow-sm focus:ring-2 focus:outline-none dark:bg-zinc-950 dark:text-zinc-100 ${
                    error
                        ? "border-red-500 focus:ring-red-500/30"
                        : "border-zinc-300 focus:ring-zinc-900/20 dark:border-zinc-700 dark:focus:ring-white/20"
                }`}
            >
                <option value="">{placeholder}</option>
                {Object.entries(options).map(([key, option]) =>
                    typeof option === "object" ? (
                        <optgroup key={key} label={key}>
                            {Object.entries(option).map(([inner, text]) => (
                                <option key={inner} value={inner}>
                                    {text}
                                </option>
                            ))}
                        </optgroup>
                    ) : (
                        <option key={key} value={key}>
                            {option}
                        </option>
                    ),
                )}
            </select>

            {error && (
                <p
                    id={`${name}-error`}
                    role="alert"
                    className="text-sm text-red-600 dark:text-red-400"
                >
                    {error}
                </p>
            )}
        </div>
    );
}
