CREATE TABLE IF NOT EXISTS `mc_plug_brand` (
    `id_brand` int UNSIGNED NOT NULL AUTO_INCREMENT,
    `name_brand` varchar(150) NOT NULL,
    `date_register` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_brand`),
    UNIQUE KEY `idx_brand_name` (`name_brand`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `mc_plug_brand_product` (
    `id_product` int UNSIGNED NOT NULL,
    `id_brand` int UNSIGNED NOT NULL,
    PRIMARY KEY (`id_product`),
    KEY `idx_brand_product_brand` (`id_brand`),
    CONSTRAINT `fk_plug_brand_product`
    FOREIGN KEY (`id_brand`) REFERENCES `mc_plug_brand` (`id_brand`)
    ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
