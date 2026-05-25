const express = require('express');
const app = express();
app.use(express.static('public')); // "posluzuje" index.html
// Automatski koristi sve iz mape public
app.get('/', (req, res) => {
res.send("Ili obican tekst ako nema HTML datoteke.");
});
app.listen(5000, () => {
console.log("Server pokrenut na http://localhost:5000");
});
