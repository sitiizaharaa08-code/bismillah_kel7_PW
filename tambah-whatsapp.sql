-- Jalankan SEKALI di phpMyAdmin: pilih database db_sora_home, tab SQL, lalu Go.
-- Menambah kolom nomor WhatsApp pada tabel properties.
ALTER TABLE properties
    ADD COLUMN no_whatsapp VARCHAR(20) NULL AFTER alamat;
