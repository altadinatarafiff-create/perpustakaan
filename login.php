<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        .card-login {
            border: 1px #b3b1b1de solid;
            padding: 40px;
            width: 320px;
            margin: auto;
            margin-top: 40px;
            background-color: #e0e4cc37;
            border-radius: 20px;
        }
    
        .login {
            padding: 20px;
            background-color: #fff;
            margin: auto;
            border-radius: 20px;
             border: 1px #b3b1b1b5 solid;
             margin-bottom:10px ;
        }
        label {
            display: block;
            font-family: 'Plus Jakarta Sans';
         
        }
    
        input {
            padding: 15px;
            width: 90%;
            border-radius: 10px;
            border: 1px black solid;
            margin-bottom: 10px;
        }

        .card-login button {
            padding: 12px;
            margin-top: 10px;
            width: 100%;
            border-radius: 10px;
            border: 1px black solid;
            background-color: #002a64;
            color: white;
            font-size: 15px;
        }

        h2 {
            font-family: 'Plus Jakarta Sans';
        }
    
    </style>
</head>
<?php 
include 'navbaruser.php';
?>
<body>
    <div class="card-login">
        <h2>Masukan Akun</h2>
        <div class="login">
        <form action="">
           <label for="">Username</label>
           <input type="text" name="username" placeholder="masukan username" required>
           <label for="">Password</label>
           <input type="text" name="password" placeholder="masukan password" required>
           <button type="submit" name="login">Masuk</button>
        </form>
        </div>
        belum punya akun?<a href="">daftar</a>
    </div>
</body>
</html>