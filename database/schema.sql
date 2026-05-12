CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    display_name VARCHAR(100),
    bio TEXT,
    profile_picture_url VARCHAR(500),
    role ENUM('user', 'admin') DEFAULT 'user',
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Lagg till index for snabb sokning.
    INDEX idx_username (username),
    INDEX idx_email (email),
    INDEX idx_role (role),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB;

-- Skapa tabell for categories.
CREATE TABLE categories (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) UNIQUE NOT NULL,
    description TEXT,
    icon_url VARCHAR(500),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    -- Lagg till index.
    INDEX idx_name (name)
) ENGINE=InnoDB;

-- Skapa tabell for videos.
CREATE TABLE videos (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    category_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    video_url VARCHAR(500) NOT NULL,
    thumbnail_url VARCHAR(500),
    duration_seconds INT NOT NULL,
    file_size_mb DECIMAL(10,2),
    view_count INT DEFAULT 0,
    like_count INT DEFAULT 0,
    dislike_count INT DEFAULT 0,
    is_active BOOLEAN DEFAULT TRUE,
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    -- Koppla foreign keys.
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT,
    
    -- Lagg till index for prestanda.
    INDEX idx_user_id (user_id),
    INDEX idx_category_id (category_id),
    INDEX idx_uploaded_at (uploaded_at),
    INDEX idx_view_count (view_count),
    INDEX idx_is_active (is_active),
    
    -- Lagg till fulltext-index for sokning.
    FULLTEXT INDEX idx_search (title, description)
) ENGINE=InnoDB;

-- Skapa tabell for tags.
CREATE TABLE tags (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(50) UNIQUE NOT NULL,
    usage_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    -- Lagg till index.
    INDEX idx_name (name),
    INDEX idx_usage_count (usage_count)
) ENGINE=InnoDB;

-- Skapa kopplingstabell mellan video och tagg.
CREATE TABLE video_tags (
    id INT PRIMARY KEY AUTO_INCREMENT,
    video_id INT NOT NULL,
    tag_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    -- Koppla foreign keys.
    FOREIGN KEY (video_id) REFERENCES videos(id) ON DELETE CASCADE,
    FOREIGN KEY (tag_id) REFERENCES tags(id) ON DELETE CASCADE,
    
    -- Stoppa samma tagg dubbelt pa samma video.
    UNIQUE KEY unique_video_tag (video_id, tag_id),
    
    -- Lagg till index.
    INDEX idx_video_id (video_id),
    INDEX idx_tag_id (tag_id)
) ENGINE=InnoDB;

-- Skapa tabell for likes och dislikes.
CREATE TABLE interactions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    video_id INT NOT NULL,
    interaction_type ENUM('like', 'dislike') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    -- Koppla foreign keys.
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (video_id) REFERENCES videos(id) ON DELETE CASCADE,
    
    -- Tillat en interaktion per user och video.
    UNIQUE KEY unique_user_video_interaction (user_id, video_id),
    
    -- Lagg till index.
    INDEX idx_user_id (user_id),
    INDEX idx_video_id (video_id),
    INDEX idx_interaction_type (interaction_type),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB;

-- Skapa tabell for watch_history.
CREATE TABLE watch_history (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    video_id INT NOT NULL,
    session_id VARCHAR(255),
    watch_duration_seconds INT NOT NULL,
    total_video_duration INT NOT NULL,
    completion_percentage DECIMAL(5,2) AS (
        (watch_duration_seconds / total_video_duration) * 100
    ) STORED,
    watched_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    -- Koppla foreign keys och tillat gastdata via NULL user_id.
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (video_id) REFERENCES videos(id) ON DELETE CASCADE,
    
    -- Lagg till index for AI-fragor.
    INDEX idx_user_id (user_id),
    INDEX idx_video_id (video_id),
    INDEX idx_session_id (session_id),
    INDEX idx_watched_at (watched_at),
    INDEX idx_completion_percentage (completion_percentage),
    INDEX idx_user_watched_at (user_id, watched_at)
) ENGINE=InnoDB;

-- Skapa tabell for sparade videor.
CREATE TABLE saved_videos (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    video_id INT NOT NULL,
    saved_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    -- Koppla foreign keys.
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (video_id) REFERENCES videos(id) ON DELETE CASCADE,
    
    -- Stoppa dubbelsparning av samma video.
    UNIQUE KEY unique_user_video_save (user_id, video_id),
    
    -- Lagg till index.
    INDEX idx_user_id (user_id),
    INDEX idx_video_id (video_id),
    INDEX idx_saved_at (saved_at)
) ENGINE=InnoDB;

-- Skapa triggers for raknare.
-- Oka view_count nar en visning laggs in.
DELIMITER $$
CREATE TRIGGER increment_view_count
AFTER INSERT ON watch_history
FOR EACH ROW
BEGIN
    UPDATE videos 
    SET view_count = view_count + 1 
    WHERE id = NEW.video_id;
END$$
DELIMITER ;

-- Uppdatera like/dislike-raknare vid ny interaktion.
DELIMITER $$
CREATE TRIGGER update_like_count
AFTER INSERT ON interactions
FOR EACH ROW
BEGIN
    IF NEW.interaction_type = 'like' THEN
        UPDATE videos 
        SET like_count = like_count + 1 
        WHERE id = NEW.video_id;
    ELSEIF NEW.interaction_type = 'dislike' THEN
        UPDATE videos 
        SET dislike_count = dislike_count + 1 
        WHERE id = NEW.video_id;
    END IF;
END$$
DELIMITER ;

-- Uppdatera raknare nar interaktion byter typ.
DELIMITER $$
CREATE TRIGGER update_interaction_change
AFTER UPDATE ON interactions
FOR EACH ROW
BEGIN
    -- Ta bort gammal effekt.
    IF OLD.interaction_type = 'like' THEN
        UPDATE videos SET like_count = like_count - 1 WHERE id = OLD.video_id;
    ELSE
        UPDATE videos SET dislike_count = dislike_count - 1 WHERE id = OLD.video_id;
    END IF;
    
    -- Lagga till ny effekt.
    IF NEW.interaction_type = 'like' THEN
        UPDATE videos SET like_count = like_count + 1 WHERE id = NEW.video_id;
    ELSE
        UPDATE videos SET dislike_count = dislike_count + 1 WHERE id = NEW.video_id;
    END IF;
END$$
DELIMITER ;

-- Minska raknare nar interaktion tas bort.
DELIMITER $$
CREATE TRIGGER delete_interaction_count
AFTER DELETE ON interactions
FOR EACH ROW
BEGIN
    IF OLD.interaction_type = 'like' THEN
        UPDATE videos SET like_count = like_count - 1 WHERE id = OLD.video_id;
    ELSE
        UPDATE videos SET dislike_count = dislike_count - 1 WHERE id = OLD.video_id;
    END IF;
END$$
DELIMITER ;

-- Oka taggens usage_count nar koppling laggs till.
DELIMITER $$
CREATE TRIGGER increment_tag_usage
AFTER INSERT ON video_tags
FOR EACH ROW
BEGIN
    UPDATE tags 
    SET usage_count = usage_count + 1 
    WHERE id = NEW.tag_id;
END$$
DELIMITER ;

-- Minska taggens usage_count nar koppling tas bort.
DELIMITER $$
CREATE TRIGGER decrement_tag_usage
AFTER DELETE ON video_tags
FOR EACH ROW
BEGIN
    UPDATE tags 
    SET usage_count = usage_count - 1 
    WHERE id = OLD.tag_id;
END$$
DELIMITER ;
