-- Geçiş: ilan başına tek fotoğraftan (listings.image_path) çoklu fotoğrafa (listing_images).
-- Yalnızca bu değişiklikten ÖNCE kurulmuş bir veritabanında, bir kez çalıştırın:
--   mysql -u root -p kidgo < database/migrations/001_listing_images.sql

CREATE TABLE IF NOT EXISTS listing_images (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    listing_id INT UNSIGNED NOT NULL,
    path       VARCHAR(255) NOT NULL COMMENT 'public/ köküne göre yol',
    sort_order SMALLINT     NOT NULL DEFAULT 0,
    created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_listing_images_listing (listing_id, sort_order),
    CONSTRAINT fk_listing_images_listing FOREIGN KEY (listing_id) REFERENCES listings(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

INSERT INTO listing_images (listing_id, path, sort_order)
SELECT id, image_path, 0 FROM listings WHERE image_path IS NOT NULL AND image_path <> '';

ALTER TABLE listings DROP COLUMN image_path;
