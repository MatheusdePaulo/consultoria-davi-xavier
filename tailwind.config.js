/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './resources/**/*.blade.php',
        './resources/**/*.js',
    ],
    theme: {
        extend: {
            colors: {
                'davi': {
                    'red': '#E10600',
                    'red-dark': '#7D0300',
                    'silver': '#9EA3A9',
                    'text': '#D6D6D6',
                    'card': 'rgba(6, 6, 6, 0.94)',
                    'black': '#000000',
                },
            },
            fontFamily: {
                'poppins': ['Poppins', 'sans-serif'],
                'anton': ['Anton', 'sans-serif'],
            },
            fontWeight: {
                'title': '800',
                'button': '700',
                'body': '400',
            },
            borderRadius: {
                'card': '20px',
            },
        },
    },
    plugins: [],
};
