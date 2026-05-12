USE daawasho;

-- Skapa testanvandare.
INSERT INTO users (username, email, password_hash, display_name, bio, role) VALUES
('admin', 'admin@daawasho.se', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Admin User', 'Platform Administrator', 'admin'),
('nils_svensson', 'nils@example.se', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Nils Svensson', 'Fotbollsfantast från Stockholm 🏆', 'user'),
('tuva_andersson', 'tuva@example.se', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Tuva Andersson', 'Gamer och streamer 🎮', 'user'),
('erik_gaming', 'erik@example.se', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Erik', 'CS2 och FIFA spelare', 'user'),
('sara_musik', 'sara@example.se', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Sara M', 'Musikälskare 🎵', 'user'),
('johan_comedy', 'johan@example.se', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Johan', 'Comedy och pranks 😂', 'user'),
('lisa_food', 'lisa@example.se', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Lisa Matlagning', 'Food blogger 🍕', 'user'),
('marcus_sport', 'marcus@example.se', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Marcus', 'Sport highlights', 'user'),
('emma_tutorial', 'emma@example.se', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Emma', 'Tutorials och guides', 'user'),
('alex_allround', 'alex@example.se', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Alex', 'Blandat innehåll', 'user');

-- Skapa testkategorier.
INSERT INTO categories (name, description) VALUES
('Sport', 'Fotboll, basket, hockey och andra sporter'),
('Gaming', 'Spel-highlights, tutorials och streams'),
('Musik', 'Musikvideor, covers och performances'),
('Comedy', 'Roliga klipp, pranks och skämt'),
('Mat & Recept', 'Matlagning och food reviews'),
('Utbildning', 'Tutorials, guider och lärande innehåll'),
('Livsstil', 'Vlogs, resor och dagliga aktiviteter'),
('Djur', 'Husdjur, roliga djurklipp och nature');

-- Skapa testtaggar.
INSERT INTO tags (name, usage_count) VALUES
('football', 0), ('soccer', 0), ('goals', 0), ('highlights', 0),
('gaming', 0), ('csgo', 0), ('fifa', 0), ('fortnite', 0),
('music', 0), ('rap', 0), ('pop', 0), ('cover', 0),
('funny', 0), ('prank', 0), ('comedy', 0), ('meme', 0),
('food', 0), ('recipe', 0), ('cooking', 0), ('baking', 0),
('tutorial', 0), ('howto', 0), ('guide', 0), ('tips', 0),
('vlog', 0), ('travel', 0), ('lifestyle', 0),
('cat', 0), ('dog', 0), ('animals', 0);

-- Skapa testvideor.

-- Lagg till sportvideor.
INSERT INTO videos (user_id, category_id, title, description, video_url, thumbnail_url, duration_seconds, file_size_mb) VALUES
(2, 1, 'Messi Bästa Mål 2024', 'Fantastiska mål från Messi säsongen 2024', 'https://r2.daawasho.se/videos/sport_001.mp4', 'https://r2.daawasho.se/thumbs/sport_001.jpg', 45, 8.5),
(8, 1, 'Champions League Highlights', 'Bästa målen från CL semifinalen', 'https://r2.daawasho.se/videos/sport_002.mp4', 'https://r2.daawasho.se/thumbs/sport_002.jpg', 60, 12.3),
(2, 1, 'Fotbollstricks Tutorial', 'Lär dig 5 coola fotbollstricks', 'https://r2.daawasho.se/videos/sport_003.mp4', 'https://r2.daawasho.se/thumbs/sport_003.jpg', 38, 7.2),
(8, 1, 'NBA Dunks Compilation', 'Veckans bästa dunks från NBA', 'https://r2.daawasho.se/videos/sport_004.mp4', 'https://r2.daawasho.se/thumbs/sport_004.jpg', 52, 10.1),
(2, 1, 'Allsvenskan Round-up', 'Sammanfattning av Allsvenskans omgång', 'https://r2.daawasho.se/videos/sport_005.mp4', 'https://r2.daawasho.se/thumbs/sport_005.jpg', 43, 8.9),
(8, 1, 'Tennis Epic Rally', 'Otrolig rally från Wimbledon', 'https://r2.daawasho.se/videos/sport_006.mp4', 'https://r2.daawasho.se/thumbs/sport_006.jpg', 25, 5.2),
(2, 1, 'Hockey Fight Compilation', 'Bästa fighterna från NHL', 'https://r2.daawasho.se/videos/sport_007.mp4', 'https://r2.daawasho.se/thumbs/sport_007.jpg', 35, 6.8),
(8, 1, 'World Cup 2026 Predictions', 'Vilka vinner VM 2026?', 'https://r2.daawasho.se/videos/sport_008.mp4', 'https://r2.daawasho.se/thumbs/sport_008.jpg', 55, 11.2),
(2, 1, 'Gym Motivation 2024', 'Träningsinspiration och tips', 'https://r2.daawasho.se/videos/sport_009.mp4', 'https://r2.daawasho.se/thumbs/sport_009.jpg', 42, 8.3),
(8, 1, 'F1 Crash Compilation', 'Krascher från F1 2024', 'https://r2.daawasho.se/videos/sport_010.mp4', 'https://r2.daawasho.se/thumbs/sport_010.jpg', 48, 9.7);

-- Lagg till gaming-videor.
INSERT INTO videos (user_id, category_id, title, description, video_url, thumbnail_url, duration_seconds, file_size_mb) VALUES
(3, 2, 'CS2 ACE Clutch', 'Insane 1v5 clutch på Mirage', 'https://r2.daawasho.se/videos/gaming_001.mp4', 'https://r2.daawasho.se/thumbs/gaming_001.jpg', 32, 6.5),
(4, 2, 'FIFA 24 Best Goals', 'Mina bästa mål i FIFA 24', 'https://r2.daawasho.se/videos/gaming_002.mp4', 'https://r2.daawasho.se/thumbs/gaming_002.jpg', 47, 9.2),
(3, 2, 'Fortnite Victory Royale', 'Solo win med 15 kills', 'https://r2.daawasho.se/videos/gaming_003.mp4', 'https://r2.daawasho.se/thumbs/gaming_003.jpg', 55, 11.0),
(4, 2, 'Valorant Highlights', 'Bästa spelat från veckan', 'https://r2.daawasho.se/videos/gaming_004.mp4', 'https://r2.daawasho.se/thumbs/gaming_004.jpg', 41, 8.1),
(3, 2, 'Minecraft Building Tips', '5 tips för bättre builds', 'https://r2.daawasho.se/videos/gaming_005.mp4', 'https://r2.daawasho.se/thumbs/gaming_005.jpg', 38, 7.5),
(4, 2, 'League of Legends Pentakill', 'Pentakill med Yasuo', 'https://r2.daawasho.se/videos/gaming_006.mp4', 'https://r2.daawasho.se/thumbs/gaming_006.jpg', 29, 5.8),
(3, 2, 'Apex Legends Squad Wipe', '3v9 situation turned around', 'https://r2.daawasho.se/videos/gaming_007.mp4', 'https://r2.daawasho.se/thumbs/gaming_007.jpg', 44, 8.7),
(4, 2, 'GTA V Funny Moments', 'Roliga stunder i GTA Online', 'https://r2.daawasho.se/videos/gaming_008.mp4', 'https://r2.daawasho.se/thumbs/gaming_008.jpg', 51, 10.2),
(3, 2, 'Rocket League Goals', 'Impossible goals compilation', 'https://r2.daawasho.se/videos/gaming_009.mp4', 'https://r2.daawasho.se/thumbs/gaming_009.jpg', 36, 7.1),
(4, 2, 'Warzone Best Loadout', 'Meta loadout för Season 3', 'https://r2.daawasho.se/videos/gaming_010.mp4', 'https://r2.daawasho.se/thumbs/gaming_010.jpg', 42, 8.4);

-- Lagg till musikvideor.
INSERT INTO videos (user_id, category_id, title, description, video_url, thumbnail_url, duration_seconds, file_size_mb) VALUES
(5, 3, 'Pop Cover - Blinding Lights', 'Min cover av The Weeknd', 'https://r2.daawasho.se/videos/music_001.mp4', 'https://r2.daawasho.se/thumbs/music_001.jpg', 48, 9.5),
(5, 3, 'Rap Freestyle 2024', 'Ny freestyle över Drake beat', 'https://r2.daawasho.se/videos/music_002.mp4', 'https://r2.daawasho.se/thumbs/music_002.jpg', 35, 7.0),
(5, 3, 'Piano Tutorial - Easy Song', 'Lär dig spela på 5 minuter', 'https://r2.daawasho.se/videos/music_003.mp4', 'https://r2.daawasho.se/thumbs/music_003.jpg', 52, 10.3),
(5, 3, 'Swedish Rap Battle', 'Epic rap battle Stockholm', 'https://r2.daawasho.se/videos/music_004.mp4', 'https://r2.daawasho.se/thumbs/music_004.jpg', 44, 8.8),
(5, 3, 'Guitar Riff Tutorial', 'Lär dig denna klassiska riff', 'https://r2.daawasho.se/videos/music_005.mp4', 'https://r2.daawasho.se/thumbs/music_005.jpg', 31, 6.2),
(5, 3, 'EDM Mix 2024', 'Best EDM tracks mashup', 'https://r2.daawasho.se/videos/music_006.mp4', 'https://r2.daawasho.se/thumbs/music_006.jpg', 58, 11.5),
(5, 3, 'Beatbox Tutorial', 'Basic beatbox för nybörjare', 'https://r2.daawasho.se/videos/music_007.mp4', 'https://r2.daawasho.se/thumbs/music_007.jpg', 39, 7.8),
(5, 3, 'Live Concert Highlight', 'Snippet från konserten', 'https://r2.daawasho.se/videos/music_008.mp4', 'https://r2.daawasho.se/thumbs/music_008.jpg', 46, 9.1);

-- Lagg till comedy-videor.
INSERT INTO videos (user_id, category_id, title, description, video_url, thumbnail_url, duration_seconds, file_size_mb) VALUES
(6, 4, 'Epic Prank on Friend', 'Han blev helt chockad 😂', 'https://r2.daawasho.se/videos/comedy_001.mp4', 'https://r2.daawasho.se/thumbs/comedy_001.jpg', 42, 8.3),
(6, 4, 'Try Not To Laugh', 'Roligaste klippet 2024', 'https://r2.daawasho.se/videos/comedy_002.mp4', 'https://r2.daawasho.se/thumbs/comedy_002.jpg', 37, 7.4),
(6, 4, 'Dad Jokes Compilation', 'Bästa pappa-skämten', 'https://r2.daawasho.se/videos/comedy_003.mp4', 'https://r2.daawasho.se/thumbs/comedy_003.jpg', 33, 6.6),
(6, 4, 'Funny Animal Fails', 'Djur gör roliga saker', 'https://r2.daawasho.se/videos/comedy_004.mp4', 'https://r2.daawasho.se/thumbs/comedy_004.jpg', 45, 9.0),
(6, 4, 'Public Pranks Sweden', 'Pranks i Stockholm city', 'https://r2.daawasho.se/videos/comedy_005.mp4', 'https://r2.daawasho.se/thumbs/comedy_005.jpg', 50, 10.0),
(6, 4, 'Stand-up Comedy Clip', 'Bästa delen av min show', 'https://r2.daawasho.se/videos/comedy_006.mp4', 'https://r2.daawasho.se/thumbs/comedy_006.jpg', 54, 10.7),
(6, 4, 'Meme Review 2024', 'Reviewing bästa memes', 'https://r2.daawasho.se/videos/comedy_007.mp4', 'https://r2.daawasho.se/thumbs/comedy_007.jpg', 41, 8.2),
(6, 4, 'Funny TikTok Duets', 'Mina roligaste duets', 'https://r2.daawasho.se/videos/comedy_008.mp4', 'https://r2.daawasho.se/thumbs/comedy_008.jpg', 38, 7.6);

-- Lagg till mat- och receptvideor.
INSERT INTO videos (user_id, category_id, title, description, video_url, thumbnail_url, duration_seconds, file_size_mb) VALUES
(7, 5, '60-Second Pasta Recipe', 'Snabb och god pasta', 'https://r2.daawasho.se/videos/food_001.mp4', 'https://r2.daawasho.se/thumbs/food_001.jpg', 60, 12.0),
(7, 5, 'Swedish Meatballs Tutorial', 'Klassiska köttbullar', 'https://r2.daawasho.se/videos/food_002.mp4', 'https://r2.daawasho.se/thumbs/food_002.jpg', 55, 11.0),
(7, 5, 'Chocolate Cake in 5 Min', 'Snabbaste kakan ever', 'https://r2.daawasho.se/videos/food_003.mp4', 'https://r2.daawasho.se/thumbs/food_003.jpg', 47, 9.4),
(7, 5, 'Sushi Making Guide', 'Gör sushi hemma', 'https://r2.daawasho.se/videos/food_004.mp4', 'https://r2.daawasho.se/thumbs/food_004.jpg', 52, 10.4),
(7, 5, 'Burger Challenge', 'Testar Sveriges bästa burgare', 'https://r2.daawasho.se/videos/food_005.mp4', 'https://r2.daawasho.se/thumbs/food_005.jpg', 44, 8.8),
(7, 5, 'Vegan Recipe Easy', 'Enkel vegansk middag', 'https://r2.daawasho.se/videos/food_006.mp4', 'https://r2.daawasho.se/thumbs/food_006.jpg', 49, 9.8),
(7, 5, 'Pizza Dough Secret', 'Hemligheten bakom perfekt deg', 'https://r2.daawasho.se/videos/food_007.mp4', 'https://r2.daawasho.se/thumbs/food_007.jpg', 51, 10.2);

-- Lagg till blandade videor.
INSERT INTO videos (user_id, category_id, title, description, video_url, thumbnail_url, duration_seconds, file_size_mb) VALUES
(9, 6, 'How to Fix Your Phone', 'Vanliga mobilproblem fixade', 'https://r2.daawasho.se/videos/edu_001.mp4', 'https://r2.daawasho.se/thumbs/edu_001.jpg', 46, 9.2),
(9, 6, 'Learn Swedish in 1 Minute', 'Snabbkurs i svenska', 'https://r2.daawasho.se/videos/edu_002.mp4', 'https://r2.daawasho.se/thumbs/edu_002.jpg', 58, 11.5),
(10, 7, 'Day in My Life Stockholm', 'Vlogg från min dag', 'https://r2.daawasho.se/videos/life_001.mp4', 'https://r2.daawasho.se/thumbs/life_001.jpg', 54, 10.8),
(10, 7, 'Travel Vlog - Göteborg', 'Weekend trip till Göteborg', 'https://r2.daawasho.se/videos/life_002.mp4', 'https://r2.daawasho.se/thumbs/life_002.jpg', 59, 11.8),
(10, 8, 'Cute Cat Compilation', 'Söta katter gör roliga saker', 'https://r2.daawasho.se/videos/animal_001.mp4', 'https://r2.daawasho.se/thumbs/animal_001.jpg', 40, 8.0),
(10, 8, 'Dog Training Tips', 'Lär din hund dessa tricks', 'https://r2.daawasho.se/videos/animal_002.mp4', 'https://r2.daawasho.se/thumbs/animal_002.jpg', 43, 8.6),
(10, 8, 'Wildlife Sweden', 'Svensk djurliv i naturen', 'https://r2.daawasho.se/videos/animal_003.mp4', 'https://r2.daawasho.se/thumbs/animal_003.jpg', 50, 10.0);

-- Koppla videor till taggar.

-- Koppla sportvideor med taggar.
INSERT INTO video_tags (video_id, tag_id) VALUES
(1, 1), (1, 3), (1, 4),  -- Messi: football, goals, highlights
(2, 1), (2, 4),          -- Champions League: football, highlights
(3, 1), (3, 21), (3, 24), -- Fotbollstricks: football, tutorial, tips
(4, 4),                  -- NBA: highlights
(5, 1), (5, 4),          -- Allsvenskan: football, highlights
(8, 1),                  -- World Cup: football
(10, 4);                 -- F1: highlights

-- Koppla gaming-videor med taggar.
INSERT INTO video_tags (video_id, tag_id) VALUES
(11, 5), (11, 6),        -- CS2: gaming, csgo
(12, 5), (12, 7),        -- FIFA: gaming, fifa
(13, 5), (13, 8),        -- Fortnite: gaming, fortnite
(14, 5), (14, 4),        -- Valorant: gaming, highlights
(15, 5), (15, 21),       -- Minecraft: gaming, tutorial
(20, 5), (20, 21);       -- Warzone: gaming, tutorial

-- Koppla musikvideor med taggar.
INSERT INTO video_tags (video_id, tag_id) VALUES
(21, 9), (21, 11), (21, 12), -- Pop Cover: music, pop, cover
(22, 9), (22, 10),       -- Rap: music, rap
(23, 9), (23, 21),       -- Piano: music, tutorial
(24, 9), (24, 10);       -- Rap Battle: music, rap

-- Koppla comedy-videor med taggar.
INSERT INTO video_tags (video_id, tag_id) VALUES
(29, 13), (29, 14),      -- Prank: funny, prank
(30, 13), (30, 16),      -- Try Not Laugh: funny, meme
(32, 13), (32, 30),      -- Animal Fails: funny, animals
(33, 14), (33, 13);      -- Public Pranks: prank, funny

-- Koppla matvideor med taggar.
INSERT INTO video_tags (video_id, tag_id) VALUES
(37, 17), (37, 18), (37, 19), -- Pasta: food, recipe, cooking
(38, 17), (38, 18), (38, 19), -- Meatballs: food, recipe, cooking
(39, 17), (39, 20),      -- Cake: food, baking
(40, 17), (40, 18);      -- Sushi: food, recipe

-- Koppla ovriga videor med taggar.
INSERT INTO video_tags (video_id, tag_id) VALUES
(44, 21), (44, 22), (44, 23), -- Tutorial: tutorial, howto, guide
(45, 25), (45, 27),      -- Vlog: vlog, lifestyle
(46, 25), (46, 26),      -- Travel: vlog, travel
(47, 28), (47, 30),      -- Cat: cat, animals
(48, 29), (48, 21);      -- Dog: dog, tutorial

-- Simulera watch_history for olika profiler.
-- Nils (user 2): fotbollsfokuserad profil.
INSERT INTO watch_history (user_id, video_id, watch_duration_seconds, total_video_duration) VALUES
(2, 1, 42, 45),   -- 93% completion (gillade Messi)
(2, 2, 55, 60),   -- 92% completion (gillade CL)
(2, 3, 35, 38),   -- 92% completion (gillade tricks)
(2, 5, 40, 43),   -- 93% completion (gillade Allsvenskan)
(2, 8, 50, 55),   -- 91% completion (gillade World Cup)
(2, 12, 15, 47),  -- 32% completion (inte intresserad av FIFA)
(2, 21, 10, 48),  -- 21% completion (inte intresserad av musik)
(2, 29, 30, 42);  -- 71% completion (gillade pranks lite)

-- Tuva (user 3): gamerprofil.
INSERT INTO watch_history (user_id, video_id, watch_duration_seconds, total_video_duration) VALUES
(3, 11, 30, 32),  -- 94% completion (gillade CS2)
(3, 13, 52, 55),  -- 95% completion (gillade Fortnite)
(3, 14, 38, 41),  -- 93% completion (gillade Valorant)
(3, 17, 42, 44),  -- 95% completion (gillade Apex)
(3, 19, 34, 36),  -- 94% completion (gillade Rocket League)
(3, 1, 8, 45),    -- 18% completion (inte intresserad av fotboll)
(3, 29, 40, 42),  -- 95% completion (gillade comedy)
(3, 47, 38, 40);  -- 95% completion (gillade katter)

-- Erik (user 4): gaming- och sportprofil.
INSERT INTO watch_history (user_id, video_id, watch_duration_seconds, total_video_duration) VALUES
(4, 12, 45, 47),  -- 96% completion (älskar FIFA)
(4, 1, 43, 45),   -- 96% completion (älskar fotboll)
(4, 2, 58, 60),   -- 97% completion (älskar CL)
(4, 11, 28, 32),  -- 88% completion (gillade CS2)
(4, 20, 40, 42);  -- 95% completion (gillade Warzone)

-- Sara (user 5): musikprofil.
INSERT INTO watch_history (user_id, video_id, watch_duration_seconds, total_video_duration) VALUES
(5, 21, 46, 48),  -- 96% completion
(5, 22, 33, 35),  -- 94% completion
(5, 23, 50, 52),  -- 96% completion
(5, 24, 42, 44),  -- 95% completion
(5, 26, 56, 58);  -- 97% completion

-- Johan (user 6): comedyprofil.
INSERT INTO watch_history (user_id, video_id, watch_duration_seconds, total_video_duration) VALUES
(6, 29, 40, 42),  -- 95% completion
(6, 30, 35, 37),  -- 95% completion
(6, 32, 43, 45),  -- 96% completion
(6, 33, 48, 50);  -- 96% completion

-- Alex (user 10): blandad profil.
INSERT INTO watch_history (user_id, video_id, watch_duration_seconds, total_video_duration) VALUES
(10, 1, 25, 45),   -- 56% completion
(10, 11, 18, 32),  -- 56% completion
(10, 21, 30, 48),  -- 63% completion
(10, 29, 35, 42),  -- 83% completion
(10, 37, 55, 60),  -- 92% completion
(10, 45, 52, 54),  -- 96% completion
(10, 47, 38, 40);  -- 95% completion

-- Lagg till likes och dislikes.
-- Nils gillar sport.
INSERT INTO interactions (user_id, video_id, interaction_type) VALUES
(2, 1, 'like'),
(2, 2, 'like'),
(2, 3, 'like'),
(2, 5, 'like'),
(2, 8, 'like'),
(2, 21, 'dislike');

-- Tuva gillar gaming.
INSERT INTO interactions (user_id, video_id, interaction_type) VALUES
(3, 11, 'like'),
(3, 13, 'like'),
(3, 14, 'like'),
(3, 17, 'like'),
(3, 19, 'like'),
(3, 29, 'like'),
(3, 1, 'dislike');

-- Erik gillar FIFA och fotboll.
INSERT INTO interactions (user_id, video_id, interaction_type) VALUES
(4, 12, 'like'),
(4, 1, 'like'),
(4, 2, 'like');

-- Sara gillar musik.
INSERT INTO interactions (user_id, video_id, interaction_type) VALUES
(5, 21, 'like'),
(5, 22, 'like'),
(5, 23, 'like');

-- Johan gillar comedy.
INSERT INTO interactions (user_id, video_id, interaction_type) VALUES
(6, 29, 'like'),
(6, 30, 'like'),
(6, 32, 'like');

-- Lagg till sparade videor.

INSERT INTO saved_videos (user_id, video_id) VALUES
(2, 1),  -- Nils sparade Messi-video
(2, 3),  -- Nils sparade tricks
(3, 11), -- Tuva sparade CS2
(3, 13), -- Tuva sparade Fortnite
(4, 12), -- Erik sparade FIFA
(5, 23), -- Sara sparade piano tutorial
(6, 29); -- Johan sparade prank
