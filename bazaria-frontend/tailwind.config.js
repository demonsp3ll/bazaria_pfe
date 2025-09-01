// tailwind.config.js
module.exports = {
  content: ["./index.html","./src/**/*.{vue,js,ts,jsx,tsx}"],
  theme: {
    extend: {
      colors: {
        primary: "#F5F1E8",
        accent: "#E76F51",
        secondary: "#264653",
     brandNeutral: "#3D3D3D",
      },
      fontFamily: {
        sans: ["Poppins", "sans-serif"],
      },
    },
  },
  plugins: [],
}
