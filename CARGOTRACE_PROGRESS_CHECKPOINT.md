CARGOTRACE PROGRESS CHECKPOINT

Status:
Antigravity telah mengerjakan Batch 1 dan Batch 2,
tetapi proses terhenti karena kuota individual habis.

Perubahan yang tercatat:
- User dan Shipment model
- ShipmentPolicy
- ShipmentExceptionPolicy
- NotificationPolicy
- UserPolicy
- SecurityHeadersMiddleware
- PasswordResetLinkController
- NewPasswordController
- Forgot password dan reset password views
- Perubahan autentikasi dan middleware
- Perubahan API shipment, tracking, exception, live location
- Perubahan dashboard dan localization
- RbacSecurityTest
- Perubahan beberapa feature tests

Pekerjaan berikutnya:
1. Audit seluruh perubahan dan git diff.
2. Periksa semua file baru dan perubahan yang belum selesai.
3. Jalankan PHP lint.
4. Jalankan seluruh PHPUnit tests.
5. Perbaiki semua kegagalan.
6. Jalankan npm build.
7. Jalankan Composer audit dan platform checks.
8. Periksa keamanan, RBAC, API, localization, dan UI.
9. Jangan hapus database, .env, backup, atau file pengguna.
10. Jangan commit, push, atau hosting tanpa persetujuan.

Jangan menganggap proyek selesai sebelum seluruh pemeriksaan
dijalankan dan hasilnya dilaporkan.
