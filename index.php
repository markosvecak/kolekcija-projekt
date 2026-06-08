<?php
session_start();

$korisnici_file = 'korisnici.json';

function ucitaj_korisnike($file) {
    if (!file_exists($file)) return [];
    $data = file_get_contents($file);
    return json_decode($data, true) ?? [];
}

$error = "";
$success = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    if (isset($_POST['registracija'])) {
        $user = trim($_POST['username']);
        $pass = trim($_POST['password']);

        if (!empty($user) && !empty($pass)) {
            $korisnici = ucitaj_korisnike($korisnici_file);

            $postoji = false;
            foreach ($korisnici as $k) {
                if ($k['username'] === $user) {
                    $postoji = true;
                    break;
                }
            }

            if ($postoji) {
                $error = "Korisničko ime već postoji!";
            } else {
                $novi_id = time() . rand(100, 999);
                $novi_korisnik = [
                    "id" => $novi_id,
                    "username" => $user,
                    "password" => password_hash($pass, PASSWORD_DEFAULT)
                ];
                $korisnici[] = $novi_korisnik;
                file_put_contents($korisnici_file, json_encode($korisnici, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
                $success = "Registracija uspješna! Sada se možete prijaviti.";
            }
        } else {
            $error = "Sva polja su obavezna za registraciju!";
        }
    }

    if (isset($_POST['prijava'])) {
        $user = trim($_POST['username']);
        $pass = trim($_POST['password']);

        if (!empty($user) && !empty($pass)) {
            $korisnici = ucitaj_korisnike($korisnici_file);
            $nadjen = false;

            foreach ($korisnici as $k) {
                if ($k['username'] === $user && password_verify($pass, $k['password'])) {
                    $_SESSION['korisnik_id'] = $k['id'];
                    $_SESSION['username'] = $k['username'];
                    $nadjen = true;
                    header("Location: nadzorna_ploca.php");
                    exit;
                }
            }

            if (!$nadjen) {
                $error = "Netočno korisničko ime ili lozinka!";
            }
        } else {
            $error = "Sva polja su obavezna za prijavu!";
        }
    }

    if (isset($_POST['promjena_lozinke'])) {
        $user = trim($_POST['reset_username']);
        $nova_lozinka = trim($_POST['nova_lozinka']);

        if (!empty($user) && !empty($nova_lozinka)) {
            $korisnici = ucitaj_korisnike($korisnici_file);
            $izmijenjeno = false;

            foreach ($korisnici as $kljuc => $k) {
                if ($k['username'] === $user) {
                    $korisnici[$kljuc]['password'] = password_hash($nova_lozinka, PASSWORD_DEFAULT);
                    $izmijenjeno = true;
                    break;
                }
            }

            if ($izmijenjeno) {
                file_put_contents($korisnici_file, json_encode($korisnici, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
                $success = "Lozinka je uspješno promijenjena! Sada se možete prijaviti s novom lozinkom.";
            } else {
                $error = "Korisničko ime ne postoji u sustavu!";
            }
        } else {
            $error = "Sva polja su obavezna za promjenu lozinke!";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="hr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sustav Prijava - Kolekcija</title>
    <link rel="stylesheet" href="stil.css">
</head>
<body>
    <div class="container" style="max-width: 500px;">
        <h2>Glazbena Kolekcija 💿</h2>
        <p style="color: var(--text-muted); font-size: 14px; margin-bottom: 25px;">Prijavite se ili registrirajte za upravljanje svojom kolekcijom izdanja.</p>

        <?php if ($error): ?> <div class="error"><?php echo $error; ?></div> <?php endif; ?>
        <?php if ($success): ?> <div class="success"><?php echo $success; ?></div> <?php endif; ?>

        <div id="prijava-sekcija">
            <h3>Prijava</h3>
            <form method="POST" autocomplete="off">
                <div class="form-group" style="margin-bottom: 15px;">
                    <label>Korisničko ime:</label>
                    <input type="text" name="username" required>
                </div>
                <div class="form-group" style="margin-bottom: 20px;">
                    <label>Lozinka:</label>
                    <input type="password" name="password" required>
                </div>
                <button type="submit" name="prijava" class="btn btn-primarni">Prijavi se</button>
            </form>
            <p style="text-align: center; margin-top: 15px; font-size: 14px;">
                Nemate račun? <a href="#" onclick="prikaziSekciju('registracija-sekcija')" style="color: #7c4dff; font-weight:600; text-decoration:none;">Registrirajte se</a>
            </p>
            <p style="text-align: center; margin-top: 5px; font-size: 14px;">
                <a href="#" onclick="prikaziSekciju('Zaboravili-sekcija')" style="color: var(--text-muted); text-decoration:underline;">Promjena lozinke</a>
            </p>
        </div>

        <div id="registracija-sekcija" style="display: none;">
            <h3>Registracija</h3>
            <form method="POST" autocomplete="off">
                <div class="form-group" style="margin-bottom: 15px;">
                    <label>Korisničko ime:</label>
                    <input type="text" name="username" required>
                </div>
                <div class="form-group" style="margin-bottom: 20px;">
                    <label>Lozinka:</label>
                    <input type="password" name="password" required>
                </div>
                <button type="submit" name="registracija" class="btn btn-sekundarni">Registriraj se</button>
            </form>
            <p style="text-align: center; margin-top: 15px; font-size: 14px;">
                Već imate račun? <a href="#" onclick="prikaziSekciju('prijava-sekcija')" style="color: #7c4dff; font-weight:600; text-decoration:none;">Prijavite se</a>
            </p>
        </div>

        <div id="Zaboravili-sekcija" style="display: none;">
            <h3>Promjena lozinke</h3>
            <div style="background: rgba(255, 152, 0, 0.12); border-left: 4px solid #ff9800; color: #ffb74d; padding: 12px; border-radius: 6px; font-size: 13px; margin-bottom: 20px; line-height: 1.5;">
                ⚠️ <strong>Napomena:</strong> Pravit ćemo da ste dobili verifikacijski mail - ova promjena lozinke služi kao demonstracija te ovo nikako ne smije postojati na realnom projektu!
            </div>
            <form method="POST" autocomplete="off">
                <div class="form-group" style="margin-bottom: 15px;">
                    <label>Korisničko ime (Username):</label>
                    <input type="text" name="reset_username" required placeholder="Korisničko ime vašeg računa">
                </div>
                <div class="form-group" style="margin-bottom: 20px;">
                    <label>Nova lozinka:</label>
                    <input type="password" name="nova_lozinka" required placeholder="Unesite novu lozinku">
                </div>
                <button type="submit" name="promjena_lozinke" class="btn btn-neutralni">Promijeni lozinku</button>
            </form>
            <p style="text-align: center; margin-top: 15px; font-size: 14px;">
                Vrati se natrag na <a href="#" onclick="prikaziSekciju('prijava-sekcija')" style="color: #7c4dff; font-weight:600; text-decoration:none;">Prijavu</a>
            </p>
        </div>

        <button type="button" class="theme-toggle-btn" onclick="promjeniTemu()" style="margin-top: 20px; width: 100%; padding: 10px; cursor: pointer;">
            Promijeni način (Svijetlo / Tamno)
        </button>
    </div>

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

        function prikaziSekciju(idSekcije) {
            document.getElementById('prijava-sekcija').style.display = 'none';
            document.getElementById('registracija-sekcija').style.display = 'none';
            document.getElementById('Zaboravili-sekcija').style.display = 'none';
            
            document.getElementById(idSekcije).style.display = 'block';
            
            let errorDiv = document.querySelector('.error');
            let successDiv = document.querySelector('.success');
            if(errorDiv) errorDiv.style.display = 'none';
            if(successDiv) successDiv.style.display = 'none';
        }
    </script>
</body>
</html>