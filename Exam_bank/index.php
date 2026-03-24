<?php include('db_connect.php'); ?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>HAYES Exam System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@200;300;400&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Kanit', sans-serif; background-color: #1a1a1a; }
        .bg-stone-texture {
            background-image: linear-gradient(rgba(0,0,0,0.7), rgba(0,0,0,0.7)), 
                              url('https://images.unsplash.com/photo-1533038590840-1cde6e668a91?q=80&w=2000');
            background-size: cover; background-position: center;
        }
    </style>
</head>
<body class="h-screen overflow-hidden">
    <div class="relative h-full w-full bg-stone-texture flex">
        <div class="flex-1 flex flex-col justify-center px-12 md:px-24">
            <h1 class="text-white text-6xl md:text-8xl font-light mb-4 leading-tight"> Question <br> <span class="font-normal text-[#4a7c8c]"> BankSystem </span></h1>
            <p class="text-gray-400 text-lg max-w-md mb-8 font-extralight tracking-wide">ระบบจัดการคลังข้อสอบ สาขาเทคโนโลยีสารสนเทศและมัลติมีเดีย คณะเทคโนโลยีการจัดการ</p>
            <div class="flex gap-4">
            <a href="login.php" class="bg-[#3a5a65] hover:bg-[#4a7c8c] text-white px-10 py-3 uppercase tracking-widest text-sm transition">Login</a>
            <a href="register.php" class="border border-[#3a5a65] text-white px-10 py-3 uppercase tracking-widest text-sm hover:bg-[#3a5a65] transition">Register</a>
            </div>
        </div>
        <div class="w-64 flex flex-col justify-center items-end pr-12 gap-8 border-l border-white/10">
            <div class="text-white text-2xl font-light mb-12 italic text-right opacity-50"></div>
            <nav class="flex flex-col items-end gap-6">
                <a href="index.php" class="text-[#4a7c8c] uppercase tracking-widest text-sm py-1 border-b border-[#4a7c8c]">Home</a>
                <a href="login.php" class="text-white uppercase tracking-widest text-sm py-1 hover:text-[#4a7c8c] transition">Login</a>
                <a href="register.php" class="text-white uppercase tracking-widest text-sm py-1 hover:text-[#4a7c8c] transition">Register</a>
            </nav>
        </div>
    </div>
</body>
</html>