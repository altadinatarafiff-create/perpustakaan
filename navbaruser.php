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
        .main{
            display: flex;
            font-family: 'Plus Jakarta Sans';
            justify-content: space-around;
            align-items: center;
            border-bottom: 1px  #b3b1b1de solid;
        }
        .perpu{
            display: flex;
            align-items: center;
            font-size: 0.9rem;
        }
        .navv{
            display: flex;
            gap: 25px;
            font-family: inter;
            
        }
        .navv a{
            text-decoration: none;
            color: black;
            opacity: 0.7;
        }
        .masdaf{
            font-family: inter;
            opacity: 0.95;
            /* border: none; */
        }
        .masdaf button{
            border: none;
        }
    </style>
</head>
<body>
    <div class="main">
        <div class="perpu">
            <h1>Judul nya apa woi</h1>
        </div>
        <div class="nav">
            <nav class="navv">
                <a href="">Dashboard</a>
                <a href="">Pinjam</a>
                <a href="">Kembali</a>
            </nav>
        </div>
        <div class="masdaf">
            <button>Masuk</button>
            <button>Daftar</button>
        </div>
    </div>
</body>
</html>