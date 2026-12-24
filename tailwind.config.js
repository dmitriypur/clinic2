/** @type {import('tailwindcss').Config} */
const defaultTheme = require("tailwindcss/defaultTheme");
const plugin = require('tailwindcss/plugin');
module.exports = {
  content: [
    "./resources/**/*.blade.php",
    "./app/View/**/*.php",
    "./resources/**/*.js",
    "./resources/**/*.vue",
    "./vendor/awcodes/filament-curator/resources/**/*.blade.php",
  ],
  // CMS utilities must match complete class names. Unbounded patterns also match
  // top-* via p-*, directional radii and every colour/opacity suffix.
  // Other classes used explicitly in Blade/Vue/JS are still picked up by content.
  safelist: [
    "swiper-pagination-bullet",
    "flex",
    "inline-flex",
    "flex-col",
    "flex-wrap",
    "items-start",
    "items-center",
    "items-end",
    "justify-start",
    "justify-center",
    "justify-between",
    "justify-end",
    "grow",
    "shrink-0",
    "w-full",
    "md:w-1/2",
    "xl:w-1/3",
    "-mx-2",
    "p-2",
    "h-full",
    "md:w-[calc(33.333%_-_1rem)]",
"md:gap-6",
    {
      pattern: /^grid-cols-(1|2|3|4|5|6|7|8|9|10|11|12)$/,
      variants: ["sm", "md", "lg", "xl"],
    },
    {
      pattern: /^(gap|p|px|py|pt|pr|pb|pl)-(0|1|2|3|4|5|6|8|10|12|16|20|24)$/,
      variants: ["sm", "md", "lg", "xl"],
    },
    {
      pattern: /^(w|h|min-w|min-h|max-w|max-h)-(0|4|6|8|10|12|16|20|24|32|40|48|56|64|72|80|96|auto|full|screen|min|max|fit)$/,
      variants: ["sm", "md", "lg", "xl"],
    },
    {
      pattern: /^rounded(-none|-sm|-md|-lg|-xl|-2xl|-3xl|-full|-20)?$/,
      variants: ["sm", "md", "lg", "xl"],
    },
    {
      pattern: /^(bg|text|border)-(transparent|white|surface|surface-subdued|heading|interactive|interactive-hovered|action-primary|action-primary-light|action-primary-hovered|action-secondary)$/,
      variants: ["hover", "sm", "md", "lg", "xl"],
    },
    'bg-action-primary/5',
    'bg-action-primary/10',
    'bg-action-primary/20',
    'bg-action-primary/30',
    'bg-action-primary/50',
  ],
  theme: {
    extend: {
      width: {
        "250": "250px",
        "18": "4.5rem",
      },
      height: {
        "18": "4.5rem",
      },
      maxWidth: {
        '22': '5.3rem',
      },
      minWidth: {
        "18": "4.5rem",
        '22': '5.3rem',
      },
      boxShadow: {
        'calendar': '0px 20px 40px 0px rgba(0, 0, 0, 0.05)',
        'interactive-s': '0px 0px 3px 0px rgba(31, 52, 98, 0.28)',
        'card-review': '0px 2px 4px -2px rgba(0, 0, 0, 0.1), 0px 4px 6px -1px rgba(0, 0, 0, 0.1)',
        'tag-service': '0px 0px 1.8px 0px rgba(31, 52, 98, 0.26)',
        'top-bottom': '0 -4px 8px -1px rgba(0, 0, 0, 0.05), 0 4px 8px -1px rgba(0, 0, 0, 0.05)',
      },
      borderRadius: {
        "20": "1.25rem",
      },
      backgroundImage: {
        "radial-gradient": "radial-gradient(var(--tw-gradient-stops))",
      },
      backgroundColor: {
        strong: "#dde0e4",
      },
      grayscale: {
        70: '70%',
      },
      colors: {
        surface: "#fff",
        "surface-subdued": "#EBF0F3",
        "icon-subdued": "#BABFC1",
        interactive: "#1F3462",
        "interactive-50": "rgba(31, 52, 98, 0.5)",
        "interactive-hovered": "#40598E",
        "interactive-button-hovered": "#241F62",
        heading: "#1F3462",
        backdrop: "#1F3462",
        "action-primary-light": "#FDEDDD",
        "action-primary": "#F5841F",
        "action-primary-hovered": "#F56C1F",
        "action-primary-pressed": "#F56C1F",
        "action-secondary": "#384349",
        "action-secondary-hovered": "#12181B",
        "action-secondary-pressed": "#12181B",
        vk: "#4E7CBF",
        disabled: "#ebecef",
        "border-interactive-focus": "rgba(62, 125, 213, 1)",
        "blue-label": "#3981F1",
        "blue-lite": "#83C3FF",
        "blue-superlite": "#ECF3FF",
        "action-primary-100": "#fcddbf",
        "action-primary-200": "#fabe88",
        "action-primary-300": "#f79c4a",
        "action-primary-400": "#f58420",
        "body-gray": "#E5E7EB",
        "blue-gray": "#CBD3E5",
        "light-gray": "#F6F7F9",
        "blue-dark": "#0D103B",
        "tags": "rgba(29, 29, 29, 0.4)",
      },
      textColor: {
        subdued: "#87909b",
        critical: "#c5280c",
        disabled: "#A4ACAF",
        tags: "rgba(29, 29, 29, 0.4)",
      },
      fill: {
        "icon-subdued": "#87909b",
      },
      borderColor: {
        default: "#BABFC1",
      },

      container: {
        center: true,
        screens: {
          "2xl": "1306px",
        },
        padding: {
          DEFAULT: "1rem",
        },
      },
      fontSize: {
        "es": "0.625rem",
        "55": "55px",
        "40": "40px",
      },
      fontFamily: {
        sans: ["GilroyWeb", ...defaultTheme.fontFamily.sans],
        bebas: ["'Bebas Neue Light'", "sans-serif"],
      },
  
          animation: {
        backdrop: "fade-in 200ms 1 forwards",
        "spin-fast": "spin 500ms linear infinite",
      },
      keyframes: {
        "fade-in": {
          to: { opacity: ".8" },
        },
      },
      screens: {
        "high-contrast": { raw: "(-ms-high-contrast: active)" },
        "forced-colors": { raw: "(forced-colors: active)" },
        "md-down": { max: "767px" },
      },
      backgroundImage: {
        "checkbox-checked": `url("data:image/svg+xml,<svg viewBox='0 0 16 16' fill='white' xmlns='http://www.w3.org/2000/svg'><path d='M12.207 4.793a1 1 0 010 1.414l-5 5a1 1 0 01-1.414 0l-2-2a1 1 0 011.414-1.414L6.5 9.086l4.293-4.293a1 1 0 011.414 0z'/></svg>")`,
      },
      letterSpacing: {
        between: '-.04em',
      },
      lineHeight: {
        '14': '4rem',
      }
    },
  },
  plugins: [
    plugin(function ({ addVariant }) {
      addVariant('accessibility', '[data-accessibility="true"] &');
    }),
  ],
};
