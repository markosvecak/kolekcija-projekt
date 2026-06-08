<?php
session_start();

if (!isset($_SESSION['korisnik_id'])) {
    header("Location: index.php");
    exit;
}

$trenutni_korisnik_id = $_SESSION['korisnik_id'];
$kolekcija_file = 'kolekcija.json';

$error = "";
$success = "";

function ucitaj_podatke($file) {
    if (!file_exists($file)) return [];
    $data = file_get_contents($file);
    return json_decode($data, true) ?? [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['dodaj_medij'])) {
        $izvodjac = trim($_POST['izvodjac']);
        $album = trim($_POST['album']);
        $zanr = trim($_POST['zanr']);
        $godina_input = trim($_POST['godina']);
        $izdavac = trim($_POST['izdavac']);
        $stanje = $_POST['stanje'];
        $tip_medija = $_POST['tip_medija'];
        $napomena = trim($_POST['napomena']);
        $vrijednost = $_POST['vrijednost'] !== '' ? floatval($_POST['vrijednost']) : null;

        $godina = $godina_input !== '' ? intval($godina_input) : null;
        $prikaz_izdavac = $izdavac !== '' ? $izdavac : null;

        if (!empty($izvodjac) && !empty($album) && !empty($tip_medija) && !empty($stanje)) {
            $kolekcija = ucitaj_podatke($kolekcija_file);
            
            $novi_medij = [
                "korisnik_id" => $trenutni_korisnik_id,
                "izvodjac" => $izvodjac,
                "album" => $album,
                "zanr" => $zanr,
                "godina" => $godina,
                "izdavac" => $prikaz_izdavac,
                "stanje" => $stanje,
                "tip_medija" => $tip_medija,
                "vrijednost" => $vrijednost,
                "napomena" => $napomena
            ];

            $kolekcija[] = $novi_medij;
            file_put_contents($kolekcija_file, json_encode($kolekcija, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            
            // PREUSMJERAVANJE NAKON DODAVANJA
            header("Location: " . $_SERVER['PHP_SELF']);
            exit;
        } else {
            $error = "Sva obavezna polja moraju biti ispravno popunjena i odabrana!";
        }
    }

    if (isset($_POST['obrisi_medij'])) {
        $indeks_za_brisanje = intval($_POST['medij_indeks']);
        $kolekcija = ucitaj_podatke($kolekcija_file);

        if (isset($kolekcija[$indeks_za_brisanje])) {
            if ($kolekcija[$indeks_za_brisanje]['korisnik_id'] == $trenutni_korisnik_id) {
                unset($kolekcija[$indeks_za_brisanje]);
                $kolekcija = array_values($kolekcija);
                file_put_contents($kolekcija_file, json_encode($kolekcija, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
                
                // PREUSMJERAVANJE NAKON BRISANJA
                header("Location: " . $_SERVER['PHP_SELF']);
                exit;
            } else {
                $error = "Nemate ovlasti za brisanje ovog izdanja!";
            }
        } else {
            $error = "Izdanje ne postoji!";
        }
    }
}

$sva_izdanja = ucitaj_podatke($kolekcija_file);

$ukupna_vrijednost = 0;
foreach ($sva_izdanja as $izdanje) {
    if (isset($izdanje['korisnik_id']) && $izdanje['korisnik_id'] == $trenutni_korisnik_id) {
        $ukupna_vrijednost += (isset($izdanje['vrijednost']) && $izdanje['vrijednost'] !== null) ? $izdanje['vrijednost'] : 0;
    }
}
?>
<!DOCTYPE html>
<html lang="hr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Moja Kolekcija</title>
    <link rel="stylesheet" href="stil.css">
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            if (localStorage.getItem("theme") === "light") {
                document.body.classList.add("light-theme");
            }
        });

        function promjeniTemu() {
            document.body.classList.toggle("light-theme");
            if (document.body.classList.contains("light-theme")) {
                localStorage.setItem("theme", "light");
            } else {
                localStorage.setItem("theme", "dark");
            }
        }

        function pretraziKolekciju() {
            let input = document.getElementById("searchBox").value.toLowerCase();
            let rows = document.querySelectorAll("#kolekcijaTablica tbody tr.medij-row");
            
            rows.forEach(row => {
                let text = row.textContent.toLowerCase();
                if (text.includes(input)) {
                    row.style.display = "";
                } else {
                    row.style.display = "none";
                }
            });
        }
    </script>
</head>
<body>
    <div class="container">
        <div class="dashboard-header">
            <h2>Pozdrav, <?php echo htmlspecialchars($_SESSION['username']); ?>! 👋</h2>
            <a href="logout.php" class="logout-btn">Odjava</a>
        </div>
        
        <?php if ($error): ?> <div class="error"><?php echo $error; ?></div> <?php endif; ?>
        <?php if ($success): ?> <div class="success"><?php echo $success; ?></div> <?php endif; ?>

        <h3>Dodaj novi medij u kolekciju</h3>
        <form method="POST" autocomplete="off">
            <div class="form-grid">
                <div class="form-group">
                    <label>Izvođač / Bend:</label>
                    <input type="text" name="izvodjac" required>
                </div>
                <div class="form-group">
                    <label>Naziv albuma:</label>
                    <input type="text" name="album" required>
                </div>
            </div>
            
            <div class="form-grid">
                <div class="form-group">
                    <label>Žanr:</label>
                    <input type="text" name="zanr" placeholder="Npr. Rock, Jazz...">
                </div>
                <div class="form-group">
                    <label>Godina izdanja:</label>
                    <input type="number" name="godina" min="1900" max="2026">
                </div>
            </div>

            <div class="form-grid">
                <div class="form-group">
                    <label>Izdavač medija:</label>
                    <input type="text" name="izdavac">
                </div>
                <div class="form-group">
                    <label>Tip medija:</label>
                    <select name="tip_medija" required>
                        <option value="" disabled selected>-- Odaberi format --</option>
                        <option value="LP">LP</option>
                        <option value="Maxi Single">Maxi Single</option>
                        <option value="Single">Single</option>
                        <option value="CD">CD</option>
                        <option value="Kazeta">Kazeta</option>
                        <option value="Ostalo">Ostalo</option>
                    </select>
                </div>
            </div>

            <div class="form-grid">
                <div class="form-group">
                    <label>Stanje medija:</label>
                    <select name="stanje" required>
                        <option value="" disabled selected>-- Odaberi stanje --</option>
                        <option value="Mint">Mint</option>
                        <option value="Excellent">Excellent</option>
                        <option value="Very Good">Very Good</option>
                        <option value="Good">Good</option>
                        <option value="Fair/Poor">Fair/Poor</option>
                        <option value="Nepoznato">Nepoznato</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Procijenjena vrijednost (€):</label>
                    <input type="number" name="vrijednost" step="0.01" min="0">
                </div>
            </div>

            <div class="form-group" style="margin-bottom: 20px;">
                <label>Napomena:</label>
                <input type="text" name="napomena">
            </div>

            <button type="submit" name="dodaj_medij" class="btn btn-primarni">Spremi u kolekciju</button>
        </form>

        <hr>

        <h3>Moja osobna kolekcija</h3>
        
        <input type="text" id="searchBox" class="search-box" onkeyup="pretraziKolekciju()" autocomplete="off" placeholder="Pretraži kolekciju...">

        <div class="table-responsive">
            <table id="kolekcijaTablica">
                <thead>
                    <tr>
                        <th>Izvođač</th>
                        <th>Album</th>
                        <th>Žanr</th>
                        <th>Godina</th>
                        <th>Izdavač</th>
                        <th>Format</th>
                        <th>Stanje</th>
                        <th>Napomena</th>
                        <th>Vrijednost</th>
                        <th class="akcija-cell">Akcija</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $brojac = 0;
                    foreach ($sva_izdanja as $kljuc => $izdanje) {
                        if (isset($izdanje['korisnik_id']) && $izdanje['korisnik_id'] == $trenutni_korisnik_id) {
                            $brojac++;
                            $prikaz_zanr = (!empty($izdanje['zanr'])) ? htmlspecialchars($izdanje['zanr']) : '-';
                            $prikaz_godina = (!empty($izdanje['godina'])) ? $izdanje['godina'] : '-';
                            $prikaz_izdavac = (!empty($izdanje['izdavac'])) ? htmlspecialchars($izdanje['izdavac']) : '-';
                            $prikaz_tip = isset($izdanje['tip_medija']) ? $izdanje['tip_medija'] : '-';
                            $prikaz_stanje = isset($izdanje['stanje']) ? $izdanje['stanje'] : '-';
                            $prikaz_napomena = (!empty($izdanje['napomena'])) ? htmlspecialchars($izdanje['napomena']) : '-';
                            $prikaz_vrijednost = (isset($izdanje['vrijednost']) && $izdanje['vrijednost'] !== null) ? number_format(floatval($izdanje['vrijednost']), 2, ',', '.') . " €" : "Nepoznato";

                            echo "<tr class='medij-row'>";
                            echo "<td>" . htmlspecialchars($izdanje['izvodjac']) . "</td>";
                            echo "<td>" . htmlspecialchars($izdanje['album']) . "</td>";
                            echo "<td>" . $prikaz_zanr . "</td>";
                            echo "<td>" . $prikaz_godina . "</td>";
                            echo "<td>" . $prikaz_izdavac . "</td>";
                            echo "<td>" . htmlspecialchars($prikaz_tip) . "</td>";
                            echo "<td>" . htmlspecialchars($prikaz_stanje) . "</td>";
                            echo "<td>" . $prikaz_napomena . "</td>";
                            echo "<td>" . $prikaz_vrijednost . "</td>";
                            echo "<td class='akcija-cell'>
                                    <form method='POST' style='margin:0;' onsubmit='return confirm(\"Sigurno?\");'>
                                        <input type='hidden' name='medij_indeks' value='" . $kljuc . "'>
                                        <button type='submit' name='obrisi_medij' class='btn-obrisi'>Ukloni</button>
                                    </form>
                                  </td>";
                            echo "</tr>";
                        }
                    }
                    if ($brojac === 0) {
                        echo "<tr><td colspan='10' style='text-align:center;'>Kolekcija je prazna.</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>

        <div class="stats-container">
            <div class="stats-box">
                Ukupna vrijednost: <span><?php echo number_format($ukupna_vrijednost, 2, ',', '.'); ?> €</span>
            </div>
        </div>

        <button type="button" class="theme-toggle-btn" onclick="promjeniTemu()">Promijeni temu</button>
    </div>
</body>
</html>