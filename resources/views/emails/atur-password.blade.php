<!DOCTYPE html>
<html lang="id">
<body style="font-family: Arial, sans-serif; color:#1e293b;">
    <p>Halo {{ $nama }},</p>
    <p>Admin komunitas telah mendaftarkan akun HerbaLife Track untuk Anda. Klik tombol di bawah untuk membuat password.</p>
    <p>
        <a href="{{ $tautan }}" style="display:inline-block;background:#0f172a;color:#ffffff;padding:10px 18px;border-radius:6px;text-decoration:none;">Buat Password</a>
    </p>
    <p style="font-size:13px;color:#64748b;">Tautan berlaku selama {{ $jam }} jam. Jika tombol tidak berfungsi, salin tautan ini ke peramban Anda:<br>{{ $tautan }}</p>
    <p style="font-size:13px;color:#64748b;">Jika Anda tidak merasa mendaftar, abaikan email ini.</p>
</body>
</html>
