import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.tsx',
    ],

    theme: {
        extend: {
            colors: {
                "inverse-primary": "#bec6e0",
                "outline-variant": "#c6c6cd",
                "primary-container": "#131b2e",
                "background": "#f7f9fb",
                "surface-container-low": "#f2f4f6",
                "outline": "#76777d",
                "surface-dim": "#d8dadc",
                "on-error": "#ffffff",
                "on-primary-fixed-variant": "#3f465c",
                "inverse-surface": "#2d3133",
                "on-secondary": "#ffffff",
                "tertiary-fixed": "#fcdeb5",
                "primary-fixed-dim": "#bec6e0",
                "surface-container-lowest": "#ffffff",
                "primary-fixed": "#dae2fd",
                "secondary": "#505f76",
                "inverse-on-surface": "#eff1f3",
                "on-secondary-fixed": "#0b1c30",
                "surface": "#f7f9fb",
                "tertiary-container": "#271901",
                "on-surface": "#191c1e",
                "secondary-fixed-dim": "#b7c8e1",
                "on-tertiary": "#ffffff",
                "on-surface-variant": "#45464d",
                "on-primary": "#ffffff",
                "on-background": "#191c1e",
                "on-secondary-fixed-variant": "#38485d",
                "surface-container-highest": "#e0e3e5",
                "on-primary-fixed": "#131b2e",
                "error-container": "#ffdad6",
                "on-tertiary-fixed": "#271901",
                "on-tertiary-container": "#98805d",
                "error": "#ba1a1a",
                "primary": "#000000",
                "on-tertiary-fixed-variant": "#574425",
                "on-error-container": "#93000a",
                "on-primary-container": "#7c839b",
                "secondary-fixed": "#d3e4fe",
                "tertiary": "#000000",
                "tertiary-fixed-dim": "#dec29a",
                "surface-container-high": "#e6e8ea",
                "secondary-container": "#d0e1fb",
                "on-secondary-container": "#54647a",
                "surface-tint": "#565e74",
                "surface-variant": "#e0e3e5",
                "surface-container": "#eceef0",
                "surface-bright": "#f7f9fb",
                border: "hsl(var(--border))",
                input: "hsl(var(--input))",
                ring: "hsl(var(--ring))",
                foreground: "hsl(var(--foreground))",
            },
            borderRadius: {
                "DEFAULT": "0.125rem",
                "lg": "0.25rem",
                "xl": "0.5rem",
                "full": "0.75rem"
            },
            spacing: {
                "unit": "4px",
                "sidebar-width": "260px",
                "gutter": "24px",
                "container-padding": "32px",
                "stack-md": "16px",
                "stack-sm": "8px",
                "stack-lg": "24px"
            },
            fontFamily: {
                sans: ['Inter', ...defaultTheme.fontFamily.sans],
                "label-caps": ["Inter"],
                "code": ["Inter"],
                "h3": ["Inter"],
                "h2": ["Inter"],
                "body-md": ["Inter"],
                "h1": ["Inter"],
                "body-sm": ["Inter"]
            },
            fontSize: {
                "label-caps": ["12px", {"lineHeight": "16px", "letterSpacing": "0.05em", "fontWeight": "600"}],
                "code": ["13px", {"lineHeight": "18px", "letterSpacing": "0em", "fontWeight": "500"}],
                "h3": ["20px", {"lineHeight": "28px", "letterSpacing": "-0.01em", "fontWeight": "600"}],
                "h2": ["24px", {"lineHeight": "32px", "letterSpacing": "-0.01em", "fontWeight": "600"}],
                "body-md": ["16px", {"lineHeight": "24px", "letterSpacing": "0em", "fontWeight": "400"}],
                "h1": ["30px", {"lineHeight": "38px", "letterSpacing": "-0.02em", "fontWeight": "600"}],
                "body-sm": ["14px", {"lineHeight": "20px", "letterSpacing": "0em", "fontWeight": "400"}]
            }
        },
    },

    plugins: [forms],
};
