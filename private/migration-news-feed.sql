-- Kuthalam.in free Tamil news feed migration (idempotent: safe to run more than once)
-- Run in phpMyAdmin (select your Kuthalam database > SQL tab) or MySQL CLI. See PATCH-README.md.
SET NAMES utf8mb4;
CREATE TABLE IF NOT EXISTS news_sources (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(190) NOT NULL,
  url VARCHAR(1000) NOT NULL,
  area VARCHAR(40) NOT NULL DEFAULT 'tamilnadu',
  language VARCHAR(10) NOT NULL DEFAULT 'ta',
  enabled TINYINT(1) NOT NULL DEFAULT 1,
  sort_order INT NOT NULL DEFAULT 0,
  last_fetched_at DATETIME NULL,
  last_status VARCHAR(500) NOT NULL DEFAULT '',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_news_source_url (url(191)),
  INDEX idx_news_source_area (area, enabled)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS news_feed_items (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  source_id INT UNSIGNED NULL,
  area VARCHAR(40) NOT NULL DEFAULT 'tamilnadu',
  title VARCHAR(500) NOT NULL,
  link VARCHAR(1000) NOT NULL,
  link_hash CHAR(64) NOT NULL,
  title_hash CHAR(64) NOT NULL,
  source_name VARCHAR(190) NOT NULL DEFAULT '',
  snippet TEXT,
  published_at DATETIME NULL,
  fetched_at DATETIME NULL,
  visible TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_news_link (link_hash),
  UNIQUE KEY uniq_news_area_title (area, title_hash),
  INDEX idx_news_area_pub (area, visible, published_at),
  INDEX idx_news_pub (visible, published_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO news_sources (name,url,area,language,enabled,sort_order) VALUES ('Google News — குத்தாலம்','https://news.google.com/rss/search?q=%E0%AE%95%E0%AF%81%E0%AE%A4%E0%AF%8D%E0%AE%A4%E0%AE%BE%E0%AE%B2%E0%AE%AE%E0%AF%8D&hl=ta&gl=IN&ceid=IN:ta','kuthalam','ta',1,1) ON DUPLICATE KEY UPDATE name=VALUES(name), area=VALUES(area), sort_order=VALUES(sort_order);
INSERT INTO news_sources (name,url,area,language,enabled,sort_order) VALUES ('Google News — மயிலாடுதுறை','https://news.google.com/rss/search?q=%E0%AE%AE%E0%AE%AF%E0%AE%BF%E0%AE%B2%E0%AE%BE%E0%AE%9F%E0%AF%81%E0%AE%A4%E0%AF%81%E0%AE%B1%E0%AF%88&hl=ta&gl=IN&ceid=IN:ta','mayiladuthurai','ta',1,2) ON DUPLICATE KEY UPDATE name=VALUES(name), area=VALUES(area), sort_order=VALUES(sort_order);
INSERT INTO news_sources (name,url,area,language,enabled,sort_order) VALUES ('Google News — தஞ்சாவூர்','https://news.google.com/rss/search?q=%E0%AE%A4%E0%AE%9E%E0%AF%8D%E0%AE%9A%E0%AE%BE%E0%AE%B5%E0%AF%82%E0%AE%B0%E0%AF%8D&hl=ta&gl=IN&ceid=IN:ta','thanjavur','ta',1,3) ON DUPLICATE KEY UPDATE name=VALUES(name), area=VALUES(area), sort_order=VALUES(sort_order);
INSERT INTO news_sources (name,url,area,language,enabled,sort_order) VALUES ('Google News — நாகப்பட்டினம்','https://news.google.com/rss/search?q=%E0%AE%A8%E0%AE%BE%E0%AE%95%E0%AE%AA%E0%AF%8D%E0%AE%AA%E0%AE%9F%E0%AF%8D%E0%AE%9F%E0%AE%BF%E0%AE%A9%E0%AE%AE%E0%AF%8D&hl=ta&gl=IN&ceid=IN:ta','nagapattinam','ta',1,4) ON DUPLICATE KEY UPDATE name=VALUES(name), area=VALUES(area), sort_order=VALUES(sort_order);
INSERT INTO news_sources (name,url,area,language,enabled,sort_order) VALUES ('Google News — திருவாரூர்','https://news.google.com/rss/search?q=%E0%AE%A4%E0%AE%BF%E0%AE%B0%E0%AF%81%E0%AE%B5%E0%AE%BE%E0%AE%B0%E0%AF%82%E0%AE%B0%E0%AF%8D&hl=ta&gl=IN&ceid=IN:ta','thiruvarur','ta',1,5) ON DUPLICATE KEY UPDATE name=VALUES(name), area=VALUES(area), sort_order=VALUES(sort_order);
INSERT INTO news_sources (name,url,area,language,enabled,sort_order) VALUES ('Google News — காரைக்கால்','https://news.google.com/rss/search?q=%E0%AE%95%E0%AE%BE%E0%AE%B0%E0%AF%88%E0%AE%95%E0%AF%8D%E0%AE%95%E0%AE%BE%E0%AE%B2%E0%AF%8D&hl=ta&gl=IN&ceid=IN:ta','karaikal','ta',1,6) ON DUPLICATE KEY UPDATE name=VALUES(name), area=VALUES(area), sort_order=VALUES(sort_order);
INSERT INTO news_sources (name,url,area,language,enabled,sort_order) VALUES ('Google News — தமிழ்நாடு','https://news.google.com/rss/search?q=%E0%AE%A4%E0%AE%AE%E0%AE%BF%E0%AE%B4%E0%AF%8D%E0%AE%A8%E0%AE%BE%E0%AE%9F%E0%AF%81&hl=ta&gl=IN&ceid=IN:ta','tamilnadu','ta',1,7) ON DUPLICATE KEY UPDATE name=VALUES(name), area=VALUES(area), sort_order=VALUES(sort_order);
INSERT INTO news_sources (name,url,area,language,enabled,sort_order) VALUES ('Oneindia Tamil','https://tamil.oneindia.com/rss/tamil-fb.xml','tamilnadu','ta',1,8) ON DUPLICATE KEY UPDATE name=VALUES(name), area=VALUES(area), sort_order=VALUES(sort_order);
INSERT INTO news_sources (name,url,area,language,enabled,sort_order) VALUES ('ABP Nadu (ABP Live Tamil)','https://tamil.abplive.com/home/feed','tamilnadu','ta',1,9) ON DUPLICATE KEY UPDATE name=VALUES(name), area=VALUES(area), sort_order=VALUES(sort_order);
INSERT INTO settings (setting_key,setting_value) VALUES ('news_per_page','30') ON DUPLICATE KEY UPDATE setting_value=IF(setting_value='',VALUES(setting_value),setting_value);
INSERT INTO settings (setting_key,setting_value) VALUES ('news_home_count','6') ON DUPLICATE KEY UPDATE setting_value=IF(setting_value='',VALUES(setting_value),setting_value);
INSERT INTO settings (setting_key,setting_value) VALUES ('news_last_refresh','') ON DUPLICATE KEY UPDATE setting_value=IF(setting_value='',VALUES(setting_value),setting_value);
INSERT INTO settings (setting_key,setting_value) VALUES ('news_last_status','') ON DUPLICATE KEY UPDATE setting_value=IF(setting_value='',VALUES(setting_value),setting_value);
