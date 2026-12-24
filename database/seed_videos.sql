SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS=0;
DROP TABLE IF EXISTS `videos`;
CREATE TABLE IF NOT EXISTS `videos` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `youtube_id` VARCHAR(20) NOT NULL UNIQUE,
  `title` VARCHAR(255),
  `description` TEXT,
  `playlist` VARCHAR(190),
  `topic_category` VARCHAR(190),
  `published_at` DATETIME,
  `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
  `transcript` LONGTEXT,
  `status` ENUM('active','removed','private','embed_disabled','sync_failed') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
TRUNCATE TABLE `videos`;

INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('0G_4m3FGpGE', 'What Is Retinitis Pigmentosa? The Rare Eye Disease Causing Vision Loss15', '', 'RP Basics & Awareness', 'General', '2026-08-14 10:00:02', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('xcHucz2rHTM', 'The First Sign of RP You Can''t Ignore21', '', 'RP Basics & Awareness', 'General', '2026-08-13 10:00:06', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('cVluPgTZkJo', 'Why RP is a Rare but Global Condition28', '', 'RP Basics & Awareness', 'General', '2026-08-12 10:00:26', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('NHbXwesB7YU', 'Why RP Awareness Matters More Than You Think35', '', 'RP Basics & Awareness', 'General', '2026-08-11 10:00:02', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('ZJdhfAQyUok', 'RP Beyond Limits Video #6941', 'Script not yet available for this video. Once the voice-over is recorded and the final script is ready, the SEO description, timestamps, transcript, and hashtags will be generated.', 'RP Basics & Awareness', 'General', '2026-08-10 10:00:28', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('WGHsPWdhg48', 'Living with RP: The Struggles They Don''t Tell You43', '', 'RP Basics & Awareness', 'General', '2026-08-09 13:28:46', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('eYospyTZ9KY', 'Living with RP: The Fear of Going Out at Night50', '', 'RP Basics & Awareness', 'General', '2026-08-08 13:00:34', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('PWRntZ1sajc', 'The Emotional Side of RP No One Talks About56', '', 'RP Basics & Awareness', 'General', '2026-08-07 13:00:29', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('HZPd-_W4z4k', 'Living with RP: The Hidden Struggles You Never See63', '', 'RP Basics & Awareness', 'General', '2026-08-06 13:00:17', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('vEeXCGgXVvU', '5 RP Treatments Giving Patients the Most Hope in 2026', 'Imagine waking up one day and doctors telling you they just gave the first human a therapy designed to make eye cells young again.
That''s not science fiction anymore.
 
Part of our 2026 Treatment Breakthroughs & News series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:19 Daily Life with RP
0:40 Why It Matters
1:02 How RP Affects the Retina
1:11 Tools & Technology
1:30 Coping Strategies
1:50 Practical Tips
1:59 Treatment Landscape
2:29 Conclusion & Call to Action
 
T...', 'RP Basics & Awareness', 'General', '2026-08-05 13:00:37', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('Z0ot-Sxp3SM', 'Don''t Ignore the Mental Side of Vision Loss | Living with RP77', '', 'RP Basics & Awareness', 'General', '2026-08-02 02:02:53', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('2JbCwWWKwo0', 'Living with RP: The Daily Battle in School and Career84', '', 'RP Basics & Awareness', 'General', '2026-08-01 14:00:35', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('w3Ei2dQ6zHk', 'What It''s Like to Lose Independence to RP90', '', 'RP Basics & Awareness', 'General', '2026-07-30 10:00:31', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('hTbLC4-ob7Y', 'Breaking the Myths: RP Isn''t Rare, It''s Misunderstood97', '', 'RP Basics & Awareness', 'General', '2026-07-29 02:26:19', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('_SSGhASPSMI', 'Living with Low Vision? Watch This for RP Life Hacks103', '', 'RP Basics & Awareness', 'General', '2026-07-25 09:00:31', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('jZ3M5r3FgEA', 'What It''s Really Like to Live with RP | Patient Stories That Will Inspire You109', '', 'RP Basics & Awareness', 'General', '2026-07-23 10:00:26', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('rCCMoG58RIE', 'She Can''t See the Buttons, But She Never Gives Up | RP Story115', '', 'RP Basics & Awareness', 'General', '2026-07-21 10:00:24', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('g9RZoUe6u3o', 'What Happens When You Can''t See the Elevator Buttons? (RP Solution)123', '', 'RP Basics & Awareness', 'General', '2026-07-20 09:40:02', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('_AyV9fG72pI', 'You Won''t Believe What Happens in the First Seconds of Entering a Room with RP130', '', 'RP Basics & Awareness', 'General', '2026-07-18 10:00:21', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('Mn-GWlrSkG0', 'The Waiting Game – Turning Observation into Confidence | Living with Retinitis Pigmentosa (RP)137', '', 'RP Basics & Awareness', 'General', '2026-07-17 10:00:00', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('2zPc5XV6IwE', 'The Shadow Step Principle – Seeing Through Others’ Movements144', 'You''re walking through a crowded place, maybe an airport, a train station, or a busy street.
People are moving fast.
 
Part of our Living with RP: Daily Life & Emotions series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:14 The First Signs
0:23 Why It Matters
0:35 How It Affects Daily Life
0:47 The Emotional Impact
1:01 Coping Strategies
1:11 Practical Tips
1:17 Raising Awareness
1:37 Conclusion & Call to Action
 
This video is part of the Living with RP: Daily Life...', 'RP Basics & Awareness', 'General', '2026-07-15 10:00:18', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('gZ20V5-aKH0', 'The Secret to Moving Gracefully When You Can''t See151', 'You''re walking with someone, maybe a friend, a colleague, or your partner.
It''s evening, the lights are dim, shadows are long, and the path ahead isn''t perfectly clear.
 
Part of our Living with RP: Daily Life & Emotions series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:21 The First Signs
0:35 Why It Matters
0:42 How It Affects Daily Life
1:01 The Emotional Impact
1:04 Coping Strategies
1:18 Practical Tips
1:39 Conclusion & Call to Action
 
This video is part of t...', 'RP Basics & Awareness', 'General', '2026-07-14 05:00:34', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('riV3yU4SVQ8', 'I Can''t See My Child, But I Feel Every Moment158', 'I Can''t See My Child, But I Feel Every Moment. In this video, we break down what every RP patient, family member, and advocate needs to know — with clarity, honesty, and hope.
 
Part of our Living with RP: Daily Life & Emotions series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:17 The First Signs
0:33 Why It Matters
0:41 Real Challenges
0:51 The Emotional Impact
1:07 Coping Strategies
1:24 The Emotional Impact
1:35 Real-Life Examples
1:52 Conclusion & Call to Actio...', 'RP Basics & Awareness', 'General', '2026-07-13 03:38:00', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('vNogrsDIEjo', 'He Can''t See, But His Mind Sees More: RP Advantage165', '', 'RP Basics & Awareness', 'General', '2026-07-09 14:00:10', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('2vss8fb8e34', 'She Was Going Blind at 19… Her Story Isn''t Over. It''s Just Different.172', '', 'RP Basics & Awareness', 'General', '2026-07-07 14:00:02', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('VPSLXLfMlMY', 'Assistive Tech for RP: What You Need to Know!180', '', 'RP Basics & Awareness', 'General', '2026-07-03 13:00:05', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('8RvqWEtwdfE', 'What RP Patients Want You to Know About the White Cane186', '', 'RP Basics & Awareness', 'General', '2026-06-30 09:00:18', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('nQZV_srBJ-w', 'Top Apps & Accessibility Features Every RP Patient Should Try193', '', 'RP Basics & Awareness', 'General', '2026-06-29 13:00:00', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('tKGPDixIOCo', 'Smart Glasses & AI Tools for the Visually Impaired | A Ray of Hope for RP Patients199', '', 'RP Basics & Awareness', 'General', '2026-06-28 03:16:06', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('7flU5cpO4Kk', 'Can We See Without Eyes? Neuralink''s Bold Vision for the Blind205', '', 'RP Basics & Awareness', 'General', '2026-06-26 11:51:33', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('6pYedW4TgfU', 'RP and Family: Why Support Matters More Than You Think212', '', 'RP Basics & Awareness', 'General', '2026-06-25 14:00:29', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('Ek3cPQ-WfTU', 'RP Doesn''t Have to Be Faced Alone: Family Support Tips218', '', 'RP Basics & Awareness', 'General', '2026-06-23 12:43:03', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('-Bh2VZ2528M', 'You''re Not Alone: Finding Strength in the RP Community225', '', 'RP Basics & Awareness', 'General', '2026-06-22 15:00:12', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('dythjf--2xs', 'Gene Therapy for RP: Hope, Progress, and What’s Next in Vision Restoration232', '', 'RP Basics & Awareness', 'General', '2026-06-19 13:00:32', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('oDNWoSXaoZc', 'Gene Therapy for Vision Loss: What You Need to Know238', '', 'RP Basics & Awareness', 'General', '2026-06-18 13:00:18', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('BIKo_6aVRB8', 'Optogenetics: The Universal RP Treatment We''ve Been Waiting For245', '', 'RP Basics & Awareness', 'General', '2026-06-15 04:49:29', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('btiShh1k1wo', 'LCA Type 10: The Childhood RP Variant Explained251', 'Imagine a baby whose world begins in shadows, struggling to track faces, respond to light, or recognize movement.
For families affected by labor congenital amorosis type 10, this early vision loss begins in the very first months of life.
 
Part of our Gene Therapies & Specific Treatments series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:25 How RP Affects the Retina
0:38 Early Signs & Symptoms
0:59 How It Affects Daily Life
1:18 The Emotional Impact
1:35 How RP Aff...', 'RP Basics & Awareness', 'General', '2026-06-13 14:59:49', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('MVeLMjxYULc', 'Stop RP4 Progression with QR-1123? Here''s the Evidence258', '', 'RP Basics & Awareness', 'General', '2026-06-12 14:00:34', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('i3sGyNaw9t4', 'Luxturna: What You Need to Know About This Vision-Saving Treatment265', 'Imagine a young person walking carefully in a dim hallway, hands brushing the wall, trying to make sense of the shadows.
For many living with retinitis pigmentotosa caused by RP65 mutations, this struggle with low light environments has been a daily reality.
 
Part of our Gene Therapies & Specific Treatments series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:21 Tools & Technology
0:37 How RP Affects the Retina
0:47 Treatment Landscape
1:09 The Emotional Impact
1:26...', 'RP Basics & Awareness', 'General', '2026-06-10 13:00:04', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('igaWA6zgdeY', 'RPGR Gene Therapy: The End of X-Linked RP?270', '', 'RP Basics & Awareness', 'General', '2026-06-09 14:00:15', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('sGeLqt3paLA', 'Can QR-421a Save Your Vision? Here''s What We Know277', 'Imagine a person in their 20s or 30s who starts noticing something subtle, missing details in dim light, a shrinking visual field, trouble recognizing shapes at a distance.
For many, this is the silent beginning of RP caused by mutations in the USH2A gene.
 
Part of our Gene Therapies & Specific Treatments series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:35 Treatment Landscape
0:47 Treatment Landscape
1:04 Hope on the Horizon
1:19 Treatment Landscape
1:35 Coping...', 'RP Basics & Awareness', 'General', '2026-06-08 15:00:18', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('0tezg4Rbi_w', 'What It''s Like to See Again with the Argus II Bionic Eye283', 'Imagine someone standing in a room filled with voices and movement, but to them the world has faded into shadows.
You are kidding me.
 
Part of our Gene Therapies & Specific Treatments series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:15 The First Signs
0:28 Tools & Technology
0:40 How RP Affects the Retina
0:55 How RP Affects the Retina
1:13 Tools & Technology
1:31 Treatment Landscape
1:50 Conclusion & Call to Action
 
This video is part of the Gene Therapies & S...', 'RP Basics & Awareness', 'General', '2026-06-06 16:09:03', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('LGDKo5kgjNY', 'Going Blind from RP Is No Longer a Life Sentence — Here''s Why290', 'What if I told you that going blind from retinitis pigmentotosa is no longer a guaranteed life sentence?
For decades, an RP diagnosis meant slowly losing your peripheral vision.
 
Part of our Gene Therapies & Specific Treatments series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:22 The First Signs
0:31 Practical Tips & Strategies
0:45 How It Affects Daily Life
0:55 Hope on the Horizon
1:08 Conclusion & Call to Action
 
This video is part of the Gene Therapies & Spe...', 'RP Basics & Awareness', 'General', '2026-06-05 15:00:14', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('tkjnjZJyH2U', 'End-Stage RP: When Gene Therapy Reaches Its Limit296', '', 'RP Basics & Awareness', 'General', '2026-06-02 04:53:20', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('x9no3hAIIMk', 'Negative Genetic Test for RP? Why You Shouldn''t Lose Hope302', 'Have you ever been told your genetic test was negative even though you clearly have retinitis pigmentotosa?
Don''t lose hope because a negative result doesn''t always mean there''s no genetic cause.
 
Part of our Gene Therapies & Specific Treatments series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:22 The Genetic Basis
0:43 Diagnosis & Testing
1:00 The Genetic Basis
1:21 The Genetic Basis
1:40 Conclusion & Call to Action
 
This video is part of the Gene Therapies & S...', 'RP Basics & Awareness', 'General', '2026-05-09 06:00:46', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('f-gyVXFG3ww', 'Clinical Trials for RP: How They Work & Why They Matter in Finding a Cure308', '', 'RP Basics & Awareness', 'General', '2026-05-07 15:16:46', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('xjoqtSWk_SU', 'Stem Cell Research for RP: The Future of Vision Restoration315', '', 'RP Basics & Awareness', 'General', '2026-05-04 15:01:43', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('zbDcTpm9ogE', 'The Future of Eye Care: Innovations That Could Change Lives321', '', 'RP Basics & Awareness', 'General', '2026-05-04 09:59:38', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('fiW3bKuw4ls', 'The Future of RP Research: Breakthroughs, Hope & What’s Next for Vision Restoration328', '', 'RP Basics & Awareness', 'General', '2026-05-03 14:41:39', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('TLydHdPPKv8', 'Stem Cell Therapy for RP: What You Need to Know334', '', 'RP Basics & Awareness', 'General', '2026-05-02 08:09:26', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('8kg2sQ5MDE0', 'Why Vision Restoration Is Harder Than You Think340', 'Scientists can replace hearts and joints, so why not the retina?
Why is restoring vision one of medicine''s hardest challenges?
 
Part of our Stem Cell Research & Future Treatments series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:19 The First Signs
0:27 Why It Matters
0:38 How RP Affects the Retina
0:53 The Emotional Impact
1:10 Coping Strategies
1:17 How RP Affects the Retina
1:29 Real-Life Examples
1:39 Real Challenges
2:16 Conclusion & Call to Action
 
This vid...', 'RP Basics & Awareness', 'General', '2026-04-23 14:26:33', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('yydtC7kPDm4', 'Stem Cells for RP: Why Not All Are the Same348', '', 'RP Basics & Awareness', 'General', '2026-04-22 12:08:43', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('ina_M--0PBs', 'Why You Can’t Get Stem Cell Therapy for RP Yet355', '', 'RP Basics & Awareness', 'General', '2026-04-22 10:11:28', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('taVGY7eDxVk', 'Restoring Vision vs Stopping Blindness: The Critical Difference362', 'Restoring vision and stopping blindness are not the same thing.
That single idea causes more confusion and more heartbreak than almost any headline about stem cells and vision.
 
Part of our Stem Cell Research & Future Treatments series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:23 The First Signs
0:34 Why It Matters
0:43 How It Affects Daily Life
0:53 How RP Affects the Retina
1:11 Coping Strategies
1:30 Practical Tips
1:39 Daily Life with RP
1:49 Treatment Lands...', 'RP Basics & Awareness', 'General', '2026-04-20 01:28:04', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('e_Az7iiNG9Y', 'Stem Cell Clinics: What They Don''t Tell You370', 'Why do some stem cell treatments exist but still aren''t approved?
If stem cell research is real, why are some clinics already offering cures?
 
Part of our Stem Cell Research & Future Treatments series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:15 Treatment Landscape
0:37 Why It Matters
0:51 How It Affects Daily Life
1:04 How RP Affects the Retina
1:16 Coping Strategies
1:28 Conclusion & Call to Action
 
This video is part of the Stem Cell Research & Future Treatm...', 'RP Basics & Awareness', 'General', '2026-04-17 15:04:21', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('BSFd0MK6KeI', 'Can You See Again with RP? The Honest Answer376', 'For a long time, people believed that vision loss to retinitis pigmentotosa could never be regained.
Today, researchers are carefully questioning that assumption.
 
Part of our Stem Cell Research & Future Treatments series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:21 Daily Life with RP
0:38 Why It Matters
0:54 How RP Affects the Retina
1:17 The Emotional Impact
1:27 Family & Support
1:39 Practical Tips
1:55 Conclusion & Call to Action
 
This video is part of the...', 'RP Basics & Awareness', 'General', '2026-04-17 10:37:04', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('Gxp6xjDCbc8', 'The Future of RP Treatment: A New Era Begins383', '', 'RP Basics & Awareness', 'General', '2026-04-16 11:52:11', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('Z727fCXh2RE', 'When There''s No Treatment for Your RP Gene — What Now?389', 'For years, the hardest part of having retinitis pigmentotosa was hearing there is no treatment for your specific gene mutation.
But right now, everything is changing.
 
Part of our Stem Cell Research & Future Treatments series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:23 The First Signs
0:39 Why It Matters
0:56 How It Affects Daily Life
1:09 The Emotional Impact
1:24 Hope on the Horizon
1:50 Hope on the Horizon
2:12 Conclusion & Call to Action
 
This video is par...', 'RP Basics & Awareness', 'General', '2026-04-16 10:26:57', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('N4LekEp5GpY', 'Electricity to Slow Blindness: The RP Treatment You Haven''t Heard Of396', 'Electricity to Slow Blindness: The RP Treatment You Haven''t Heard Of. In this video, we break down what every RP patient, family member, and advocate needs to know — with clarity, honesty, and hope.
 
Part of our Stem Cell Research & Future Treatments series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:15 The First Signs
0:23 How RP Affects the Retina
0:32 Treatment Landscape
0:37 Hope on the Horizon
1:15 Conclusion & Call to Action
 
This video is part of the Stem...', 'RP Basics & Awareness', 'General', '2026-04-16 02:39:32', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('Z4O2qInxxu8', 'Why AI Is the New Best Friend for RP Kids in School402', '', 'RP Basics & Awareness', 'General', '2026-04-14 01:41:18', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('XMhy7VO6xAU', 'How AI Is Giving RP Kids Reading Superpowers (You Won''t Believe the Results!)409', '', 'RP Basics & Awareness', 'General', '2026-04-14 15:24:28', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('ysIu_va6UU8', 'The AI Note-Taking Hack That Levels the Classroom for RP415', '', 'RP Basics & Awareness', 'General', '2026-04-12 15:52:24', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('0UKGqtqrJTc', 'AI for STEM – How RP Kids Are Excelling in Math and Science Like Never Before423', '', 'RP Basics & Awareness', 'General', '2026-04-11 10:00:01', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('nBu2QFhTcOg', 'Don''t Wait: How RP Teens Are Using AI to Get Ahead430', '', 'RP Basics & Awareness', 'General', '2026-04-10 06:00:39', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('X7BBxfsJ37I', 'AI for RP: The Social Life Upgrade You Didn''t Know About437', '', 'RP Basics & Awareness', 'General', '2026-04-04 14:16:33', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('oTN0yVw4q3g', 'How AI Gives RP Teens an Unfair Advantage in School445', '', 'RP Basics & Awareness', 'General', '2026-04-03 18:00:52', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('z1M5Q42Gg_E', 'RP Kids Create Amazing Things with AI – See How452', '', 'RP Basics & Awareness', 'General', '2026-04-01 15:01:08', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('OIWOZFlAgE0', 'Protect Your Vision Naturally: Nutrition & Lifestyle Tips for RP Patients460', '', 'RP Basics & Awareness', 'General', '2026-03-31 13:30:00', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('NVqGMocJNCE', 'Blindness Couldn''t Stop Him. This Is How He Ran a Marathon467', '', 'RP Basics & Awareness', 'General', '2026-03-30 17:00:00', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('UIszXR1i3Uc', 'Living with RP: Jesse''s Story of Navigating the Dark474', 'Living with RP: Jesse''s Story of Navigating the Dark. In this video, we break down what every RP patient, family member, and advocate needs to know — with clarity, honesty, and hope.
 
Part of our Patient Stories & Real Lives series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:21 Real Challenges
0:43 Why It Matters
1:07 How It Affects Daily Life
1:29 The Emotional Impact
1:44 Coping Strategies
2:06 Practical Tips
2:26 Real-Life Examples
2:59 Treatment Landscape
3:53...', 'RP Basics & Awareness', 'General', '2026-03-29 10:00:00', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('iV9df1azSDg', 'What It''s Like Using a Smartwatch with RP483', 'Hi everyone, my name is Daniel Carter and I live in Portland, Oregon.
If you live with retinitis pigmentotosa like I do, you know how difficult small screens can become over time.
 
Part of our Patient Stories & Real Lives series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:23 Real Challenges
0:36 Why It Matters
0:47 How It Affects Daily Life
1:04 The Emotional Impact
1:17 Coping Strategies
1:25 Practical Tips
1:41 Real-Life Examples
2:06 Conclusion & Call to Action...', 'RP Basics & Awareness', 'General', '2026-03-28 11:15:45', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('dAsqyy-sD2g', 'Reading with RP: Michael''s Story of Small Text and Big Wins490', 'Hi everyone, my name is Michael Torres and I live in San Diego, California.
If you live with retinitis pigmentotosa like I do, you know that reading small text can slowly become one of the most frustrating parts of daily life.
 
Part of our Patient Stories & Real Lives series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:25 Daily Life with RP
0:41 Why It Matters
1:05 Tools & Technology
1:19 The Emotional Impact
1:31 Coping Strategies
1:49 Practical Tips
2:07 Real-Lif...', 'RP Basics & Awareness', 'General', '2026-03-27 18:30:00', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('jjE5nph1Y-k', 'I Lost Sight of My Son in a Crowded Mall — An RP Parent''s Story498', 'I Lost Sight of My Son in a Crowded Mall — An RP Parent''s Story. In this video, we break down what every RP patient, family member, and advocate needs to know — with clarity, honesty, and hope.
 
Part of our Patient Stories & Real Lives series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:13 The First Signs
0:33 Why It Matters
1:03 How It Affects Daily Life
1:26 The Emotional Impact
1:44 RP in Kids & School
2:04 Daily Life with RP
2:25 Real-Life Examples
2:51 Treatme...', 'RP Basics & Awareness', 'General', '2026-03-18 19:00:48', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('E_arSnez7No', 'RP Eye Fatigue: Emily''s Daily Strategy for Energy and Vision506', 'Hi everyone, my name is Emily Johnson and I live in Austin, Texas.
If you live with retinitis pigmentotosa like I do, you probably know that eye fatigue can build up during the day.
 
Part of our Patient Stories & Real Lives series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:31 Daily Life with RP
0:53 Tools & Technology
1:07 How It Affects Daily Life
1:28 Tools & Technology
1:45 Coping Strategies
2:04 Family & Support
2:29 Real-Life Examples
3:08 Conclusion & Call...', 'RP Basics & Awareness', 'General', '2026-03-17 11:02:06', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('SkY0PeyjYCc', 'Living with RP: How Jacob Reclaims Everyday Visual Details513', 'Hi everyone, my name is Jacob and I live in Chicago, Illinois.
If you live with retinitis pigmentotosa like I do, you know that many everyday situations depend on visual details.
 
Part of our Patient Stories & Real Lives series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:24 The First Signs
0:51 Why It Matters
1:07 Daily Life with RP
1:23 The Emotional Impact
1:46 Coping Strategies
2:06 Practical Tips
2:19 Tools & Technology
3:10 Conclusion & Call to Action
 
This...', 'RP Basics & Awareness', 'General', '2026-03-10 14:54:45', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('ltBOXz3PFHM', 'Navigating Busy Spaces with RP: Ethan''s Mobility Story521', 'Navigating Busy Spaces with RP: Ethan''s Mobility Story. In this video, we break down what every RP patient, family member, and advocate needs to know — with clarity, honesty, and hope.
 
Part of our Patient Stories & Real Lives series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:21 Real Challenges
0:45 Tools & Technology
1:01 How It Affects Daily Life
1:16 Tools & Technology
1:31 Coping Strategies
1:51 Tools & Technology
2:09 Real-Life Examples
2:54 Conclusion & Cal...', 'RP Basics & Awareness', 'General', '2026-03-10 01:00:48', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('gOsJrOe30iA', 'What If You Could Track Your RP Progress? Meet the Hope-Horizon Tracker528', '', 'RP Basics & Awareness', 'General', '2026-03-07 16:53:01', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('gRhPRMjaBfs', 'Why You Need the Hope-Horizon Tracker in Your RP Journey | Empowering Vision, Inspiring Progress534', 'If you''re living with retinitis pigmentotosa RP, you already know that it takes more than medical updates to stay strong.
It takes a system for hope.
 
Part of our Hope-Horizon Tracker & RP Tools series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:19 The First Signs
0:33 Treatment Landscape
0:55 How It Affects Daily Life
1:15 The Emotional Impact
1:24 Coping Strategies
1:34 Conclusion & Call to Action
 
This video is part of the Hope-Horizon Tracker & RP Tools serie...', 'RP Basics & Awareness', 'General', '2026-03-05 14:23:25', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('ToJRHmkSjKA', 'Why QR-1123 Was Paused: Early Trial Results Explained541', 'In our previous video, we explored how RHO mutations cause a form of retinitis pigmentotosa known as RP4 and how an experimental therapy called QR 1123 was designed to silence the toxic message at its source.
Today, let''s talk about what has happened since then.
 
Part of our 2026 Treatment Breakthroughs & News series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:31 The First Signs
0:47 Treatment Landscape
1:01 Hope on the Horizon
1:18 Practical Tips & Strategies
1:4...', 'RP Basics & Awareness', 'General', '2026-03-04 14:38:40', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('ADmr7N2tDe0', '2026 FIFA World Cup Accessibility: AI for Fans with RP548', 'What if the 2026 FIFA World Cup could be easier to follow for people living with retinitis pigmentotosa?
And what if new accessibility technologies, including AI powered tools, could help fans experience the action in ways that weren''t possible just a few years ago.
 
Part of our 2026 Treatment Breakthroughs & News series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:34 Tools & Technology
0:55 Tools & Technology
1:12 How It Affects Daily Life
1:25 Tools & Technology...', 'RP Basics & Awareness', 'General', '2026-03-01 05:50:12', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('1wQ2iSxrz_E', 'The Future of RP Treatment: A New Era Begins554', 'The Future of RP Treatment: A New Era Begins. In this video, we break down what every RP patient, family member, and advocate needs to know — with clarity, honesty, and hope.
 
Part of our Stem Cell Research & Future Treatments series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:15 Treatment Landscape
0:25 Diagnosis & Testing
0:41 Treatment Landscape
0:55 The Emotional Impact
1:05 How RP Affects the Retina
1:29 Conclusion & Call to Action
 
This video is part of the...', 'RP Basics & Awareness', 'General', '2026-02-28 14:05:09', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('3yXG_SGuMDI', 'End-Stage RP: When Gene Therapy Reaches Its Limit562', 'For people with endstage retinitis pigmentotosa, today''s treatments eventually reach a limit.
When the retina has lost nearly all of its photo receptor cells, many gene therapies and optogenetic treatments may no longer be able to restore vision because they rely on some remaining...
 
Part of our Gene Therapies & Specific Treatments series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:27 The First Signs
0:49 Why It Matters
1:07 How It Affects Daily Life
1:26 Hope on...', 'RP Basics & Awareness', 'General', '2026-02-27 13:48:38', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('M0RzAzu1uSk', 'Why Every 2026 RP Breakthrough Sounds Intense — And What It Really Means568', 'If you are living with retinitis pigmentotosa, you''ve probably noticed that almost every 2026 medical breakthrough sounds incredibly intense.
From complex gene therapy injections to robotic stem cell surgeries.
 
Part of our 2026 Treatment Breakthroughs & News series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:23 Daily Life with RP
0:42 Tools & Technology
1:00 How It Affects Daily Life
1:16 Hope on the Horizon
1:39 Daily Life with RP
2:07 Hope on the Horizon
2:34 C...', 'RP Basics & Awareness', 'General', '2026-02-25 13:38:52', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('3dS8TX1Rfmk', 'Ocugen''s OCU-400 Goes Global: What It Means for RP Patients575', 'On July 13th, Ocugen announced a major international licensing agreement with Kuwait''s Roots Pharmaceutical and Aldow International Holding to bring its promising gene therapy OCU 400 to the Middle East and North Africa.
The scale of this deal is remarkable.
 
Part of our 2026 Treatment Breakthroughs & News series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:21 Hope on the Horizon
0:37 Why It Matters
0:56 The Genetic Basis
1:07 Hope on the Horizon
1:54 Conclusion &...', 'RP Basics & Awareness', 'General', '2026-02-24 13:44:22', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('sneNpCejK4E', 'RP Treatments 2026: The Most Promising Breakthroughs Explained581', 'What if I told you that scientists are exploring not just one, but several promising treatments for Retinitis Pigmentosa?
While there''s still no universal cure, 2026 is bringing more hope than ever before.
 
Part of our 2026 Treatment Breakthroughs & News series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:22 Treatment Landscape
0:34 Treatment Landscape
0:43 The Genetic Basis
0:54 Daily Life with RP
1:11 Treatment Landscape
1:30 Conclusion & Call to Action
 
This vi...', 'RP Basics & Awareness', 'General', '2026-02-23 14:29:40', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('f5rcrYg6ldU', 'Diagnosed with RP at 27… Now He Runs Marathons 1', '', 'RP Basics & Awareness', 'General', '2026-02-22 15:41:37', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('8ehMg8na1kE', 'She Lost Her Sight at 19 — This Is What Happened Next | Retinitis Pigmentosa & Vision Loss', '', 'RP Basics & Awareness', 'General', '2026-02-20 15:18:55', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('_vm6HE9Gx30', 'She Was Going Blind at 19… Her Story Isn''t Over. It''s Just Different.', 'She Was Going Blind at 19… Her Story Isn''t Over. It''s Just Different. In this video, we break down what every RP patient, family member, and advocate needs to know — with clarity, honesty, and hope.
 
Part of our Living with RP: Daily Life & Emotions series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:14 The First Signs
0:25 Why It Matters
0:32 Hope on the Horizon
0:42 Family & Support
1:04 Coping Strategies
1:24 Practical Tips
1:43 Family & Support
2:05 Treatment L...', 'RP Basics & Awareness', 'General', '2026-02-19 16:19:22', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('AeICuSWN4XI', 'Blindness Couldn''t Stop Him. This Is How He Ran a Marathon', 'Blindness Couldn''t Stop Him. This Is How He Ran a Marathon. In this video, we break down what every RP patient, family member, and advocate needs to know — with clarity, honesty, and hope.
 
Part of our Patient Stories & Real Lives series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:15 The First Signs
0:27 Why It Matters
0:46 How It Affects Daily Life
0:56 The Emotional Impact
1:09 Coping Strategies
1:21 Practical Tips
1:32 Real-Life Examples
1:51 Family & Support
2...', 'RP Basics & Awareness', 'General', '2026-02-17 12:52:41', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('po0_Ark9iJU', 'Stem Cells for Vision Loss: Cure or Just a Slowdown? | Retinitis Pigmentosa & Vision Loss', '', 'RP Basics & Awareness', 'General', '2026-02-11 13:01:35', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('x_2fJFil7nQ', 'Can Stem Cells Really Restore Vision, or Do They Just Slow V... | Retinitis Pigmentosa & Vision Loss', '', 'RP Basics & Awareness', 'General', '2026-02-08 15:03:45', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('NAeIB_SLxck', 'Why Stem Cell Therapy for Retinitis Pigmentosa Isn’t Available Yet', '', 'RP Basics & Awareness', 'General', '2026-02-06 12:05:58', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('dpV1vVLIdf4', 'Why You Can’t Get Stem Cell Therapy for RP Yet', 'Why You Can’t Get Stem Cell Therapy for RP Yet. In this video, we break down what every RP patient, family member, and advocate needs to know — with clarity, honesty, and hope.
 
Part of our Stem Cell Research & Future Treatments series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:23 Treatment Landscape
0:41 Treatment Landscape
0:48 How It Affects Daily Life
1:03 Diagnosis & Testing
1:20 Treatment Landscape
1:35 Practical Tips
1:53 Hope on the Horizon
2:08 Treatment...', 'RP Basics & Awareness', 'General', '2026-02-05 13:28:43', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('V7N7zBjHdvw', 'Stem Cells Explained Simply Without the Hype | Retinitis Pigmentosa & Vision Loss', '', 'RP Basics & Awareness', 'General', '2026-02-03 13:00:53', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('Wp0iIg_IBqE', 'Stem Cells for RP: Why Not All Are the Same', 'Not all stem cells are the same and that matters especially when we talk about vision and diseases like retinitis pigmentotosa.
Most people hear stem cells and think of a miracle cure.
 
Part of our Stem Cell Research & Future Treatments series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:22 The First Signs
0:35 Treatment Landscape
0:49 Treatment Landscape
1:03 The Emotional Impact
1:19 Coping Strategies
1:33 How RP Affects the Retina
2:12 Conclusion & Call to Actio...', 'RP Basics & Awareness', 'General', '2026-02-02 13:09:25', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('PIIjAUn2PX0', 'Why Fixing the Retina Is Harder Than Replacing an Organ | Retinitis Pigmentosa & Vision Loss', '', 'RP Basics & Awareness', 'General', '2026-01-31 12:17:09', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('W45nQPMQRCg', 'Why Vision Restoration Is Harder Than You Think | Retinitis Pigmentosa & Vision Loss', '', 'RP Basics & Awareness', 'General', '2026-01-30 10:42:00', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('USyzGQtI4J4', 'From Vision Loss to Limitless Potential | RP Beyond Limits Community', '', 'RP Basics & Awareness', 'General', '2025-12-31 19:00:24', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('Uzx2yx7PFHg', 'Argus II Bionic Eye RESTORES SIGHT in Advanced RP Patients', '', 'RP Basics & Awareness', 'General', '2025-12-20 02:00:25', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('EhWLWgJXPPs', 'What It''s Like to See Again with the Argus II Bionic Eye | Retinitis Pigmentosa & Vision Loss', '', 'RP Basics & Awareness', 'General', '2025-12-19 02:00:14', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('N3Lj68jTXnU', 'Stopping Vision Loss in USH2A‑Related RP – The QR‑421a Breakthrough', '', 'RP Basics & Awareness', 'General', '2025-12-18 02:00:25', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('o5L1Ss-nclw', 'Can QR-421a Save Your Vision? Here''s What We Know | Retinitis Pigmentosa & Vision Loss', '', 'RP Basics & Awareness', 'General', '2025-12-17 02:00:55', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('I-tUJIGbeRc', 'RPGR Explained: Gene Therapy Hope for X-Linked Retinitis Pigmentosa', '', 'RP Basics & Awareness', 'General', '2025-12-16 02:00:16', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('3785RLJ585M', 'RPGR Gene Therapy: The End of X-Linked RP?', 'Imagine a young man walking into a dim room, blinking hard, trying to focus as the edges of his world slowly shrink.
For many families, this is the reality of X-L retinitis pigmentotosa, an especially aggressive form that often begins in childhood or adolescence.
 
Part of our Gene Therapies & Specific Treatments series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:25 Tools & Technology
0:38 How RP Affects the Retina
0:56 How RP Affects the Retina
1:17 The Emotional...', 'RP Basics & Awareness', 'General', '2025-12-15 08:00:04', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('-GUe0rjpHyc', 'Luxturna Explained: The Breakthrough Gene Therapy for RPE65-Related RP', '', 'RP Basics & Awareness', 'General', '2025-12-14 03:00:01', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('LDL0DZEqEbo', 'Luxturna Explained: The Breakthrough Gene Therapy for RPE65-Related RP', '', 'RP Basics & Awareness', 'General', '2025-12-13 02:00:32', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('BsY1DSkocB0', 'Correcting the RHO Mutation: QR-1123 & the New Fight Against RP4', '', 'RP Basics & Awareness', 'General', '2025-12-11 19:00:22', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('EhUMaK5D7EY', 'Stop RP4 Progression with QR-1123? Here''s the Evidence', 'Imagine someone who has always noticed the world changing a little faster around them.
Dim rooms becoming harder to navigate, faces becoming less defined, details slowly fading away.
 
Part of our Gene Therapies & Specific Treatments series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:23 How RP Affects the Retina
0:39 Why It Matters
0:56 How RP Affects the Retina
1:15 Hope on the Horizon
1:35 Coping Strategies
1:56 Conclusion & Call to Action
 
This video is part of...', 'RP Basics & Awareness', 'General', '2025-12-11 06:00:13', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('KmAiHUp_jms', 'Gene Editing Hope: CRISPR & RNA Therapy for LCA Type 10 Expl... | Retinitis Pigmentosa & Vision Loss', 'If you or a loved one are fighting retinitis pigmentotosa, you''ve probably been told that once your photo receptor cells die, your vision is gone forever.
Current gene therapies like Lux Turna or optogenetics like MCO010 are incredible, but they only work by saving or modifying the cells you have left.
 
Part of our 2026 Treatment Breakthroughs & News series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:31 Treatment Landscape
0:47 Treatment Landscape
1:07 How RP Affe...', 'RP Basics & Awareness', 'General', '2025-12-10 09:05:59', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('unBYtTdZcr0', 'Rewriting DNA: CRISPR & RNA Therapies for LCA Type 10 (CEP29... | Retinitis Pigmentosa & Vision Loss', '', 'RP Basics & Awareness', 'General', '2025-12-09 06:00:54', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('uokbQ_7c3yE', 'Optogenetic Therapy: Bringing Sight Back for ALL RP Types', '', 'RP Basics & Awareness', 'General', '2025-12-04 06:00:55', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('Y6KRdds33wM', 'Optogenetics: The Universal RP Treatment We''ve Been Waiting For', 'Imagine a person with retinitis pigmentotosa walking through their home, tracing familiar paths in low light, relying on memory more than vision.
Their photo receptors, the cells that once captured the world, have fallen silent.
 
Part of our Gene Therapies & Specific Treatments series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:22 How RP Affects the Retina
0:43 Why It Matters
0:55 Tools & Technology
1:17 The Emotional Impact
1:33 How RP Affects the Retina
1:50 Pra...', 'RP Basics & Awareness', 'General', '2025-12-03 13:55:27', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('sAkjUahVo0g', 'The RP Cognitive Edge – Turning a Limitation Into Strength', '', 'RP Basics & Awareness', 'General', '2025-12-02 14:28:46', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('HcZKjAF4xrs', 'He Can''t See, But His Mind Sees More: RP Advantage', 'Imagine a teenager sitting alone at a quiet table after school.
Books open, assignments spread out, the world silent for a moment.
 
Part of our Living with RP: Daily Life & Emotions series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:23 The First Signs
0:37 Why It Matters
0:47 RP in Kids & School
0:56 The Emotional Impact
1:09 Coping Strategies
1:23 Practical Tips
1:32 Real-Life Examples
1:39 Practical Tips & Strategies
1:51 Conclusion & Call to Action
 
This video...', 'RP Basics & Awareness', 'General', '2025-12-01 13:09:53', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('LajbnGnbN34', 'RP Kids Turning Imagination Into Art With AI!', '', 'RP Basics & Awareness', 'General', '2025-11-30 03:08:14', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('afO8SbLzWY4', 'RP Kids Create Amazing Things with AI – See How', 'Imagine a child sitting at a table surrounded by pencils, papers, markers, wanting to create something beautiful, but the lines on the page blur.
The colors fade, the details escape.
 
Part of our AI Tools for RP Kids & Education series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:22 Tools & Technology
0:39 Tools & Technology
0:50 How It Affects Daily Life
0:56 The Emotional Impact
1:04 Coping Strategies
1:11 RP in Kids & School
1:24 Real-Life Examples
1:39 Conclusi...', 'RP Basics & Awareness', 'General', '2025-11-29 06:00:04', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('j90vhopYfcw', 'AI Productivity Boost: RP Teens Working Faster Than Everyone!', '', 'RP Basics & Awareness', 'General', '2025-11-28 01:45:57', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('Z6Kex9ar1fg', 'How AI Gives RP Teens an Unfair Advantage in School', 'Imagine a teenager sitting at a desk laptop open trying to juggle school assignments, projects, messages, deadlines, and daily tasks.
For most students, this chaos is normal.
 
Part of our AI Tools for RP Kids & Education series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:20 The First Signs
0:29 Why It Matters
0:40 How It Affects Daily Life
0:48 RP in Kids & School
0:59 Coping Strategies
1:04 Key Takeaways
1:24 Conclusion & Call to Action
 
This video is part of th...', 'RP Basics & Awareness', 'General', '2025-11-27 13:41:45', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('_KLzPBzhtog', 'AI for RP: The Social Life Upgrade You Didn''t Know About', 'Imagine a teenager standing at the edge of a group, listening to friends talk, laugh, and exchange stories.
Everyone seems confident, moving naturally, recognizing faces instantly.
 
Part of our AI Tools for RP Kids & Education series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:23 The First Signs
0:41 Why It Matters
0:47 How It Affects Daily Life
0:56 The Emotional Impact
1:11 Coping Strategies
1:24 Practical Tips
1:36 Real-Life Examples
1:50 The Emotional Impact
2...', 'RP Basics & Awareness', 'General', '2025-11-26 13:28:53', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('oKOb2xMQ9us', 'AI for Social Confidence: How RP Teens Are Navigating Social Life Better Than Ever', '', 'RP Basics & Awareness', 'General', '2025-11-26 13:01:47', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('woQfZSDFkIQ', '“AI Career Advantage – RP Teens Preparing for the Future Early”', '', 'RP Basics & Awareness', 'General', '2025-11-25 06:01:04', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('PpkU2uRUlBo', 'Don''t Wait: How RP Teens Are Using AI to Get Ahead', 'Picture a teenager sitting at their desk late in the afternoon.
Outside, noise, laughter, movement.
 
Part of our AI Tools for RP Kids & Education series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:12 The First Signs
0:18 Why It Matters
0:23 How It Affects Daily Life
0:29 RP in Kids & School
0:59 Coping Strategies
1:15 Daily Life with RP
1:26 RP in Kids & School
1:53 Conclusion & Call to Action
 
This video is part of the AI Tools for RP Kids & Education series on...', 'RP Basics & Awareness', 'General', '2025-11-25 06:00:20', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('HElnPmciI_Y', 'AI for STEM: RP Kids Solving Math & Science Faster!', '', 'RP Basics & Awareness', 'General', '2025-11-23 14:30:11', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('NyIEmut_AiA', 'AI for STEM – How RP Kids Are Excelling in Math and Science Like Never Before', 'AI for STEM – How RP Kids Are Excelling in Math and Science Like Never Before. In this video, we break down what every RP patient, family member, and advocate needs to know — with clarity, honesty, and hope.
 
Part of our AI Tools for RP Kids & Education series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:13 The First Signs
0:28 Tools & Technology
0:39 How It Affects Daily Life
0:47 The Emotional Impact
0:51 Coping Strategies
1:05 Tools & Technology
1:19 Real-Life E...', 'RP Basics & Awareness', 'General', '2025-11-23 13:59:16', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('AmWdF8ihpHk', 'AI Note-Taking for RP Students – The Invisible Advantage Changing Classrooms', '', 'RP Basics & Awareness', 'General', '2025-11-22 06:00:14', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('29gKE_tITuY', 'The AI Note-Taking Hack That Levels the Classroom for RP', 'The AI Note-Taking Hack That Levels the Classroom for RP. In this video, we break down what every RP patient, family member, and advocate needs to know — with clarity, honesty, and hope.
 
Part of our AI Tools for RP Kids & Education series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:12 The First Signs
0:15 Why It Matters
0:24 How It Affects Daily Life
0:32 The Emotional Impact
0:38 Coping Strategies
0:41 Practical Tips
0:51 Real-Life Examples
1:01 RP in Kids & Sch...', 'RP Basics & Awareness', 'General', '2025-11-22 05:00:05', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('vXef8gqtLNQ', 'AI Reading Superpowers for RP Kids – How Low-Vision Students Are Learning Faster in 2025', '', 'RP Basics & Awareness', 'General', '2025-11-21 14:01:42', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('pLcT-Ow6Aag', 'How AI Is Giving RP Kids Reading Superpowers (You Won''t Believe the Results!)', 'Imagine a child sitting at their desk, a textbook open in front of them.
The classroom is quiet, but inside that child''s mind, there''s a storm.
 
Part of our AI Tools for RP Kids & Education series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:22 RP in Kids & School
0:35 Why It Matters
0:41 Real Challenges
0:55 RP in Kids & School
1:06 Coping Strategies
1:21 RP in Kids & School
1:36 Conclusion & Call to Action
 
This video is part of the AI Tools for RP Kids & Educat...', 'RP Basics & Awareness', 'General', '2025-11-21 13:01:45', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('zh4khm-IiQo', 'AI as the Equalizer – How RP Kids Are Rising to the Top of the Class', '', 'RP Basics & Awareness', 'General', '2025-11-20 13:02:17', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('nYfkgHy-KVI', 'Why AI Is the New Best Friend for RP Kids in School', 'Why AI Is the New Best Friend for RP Kids in School. In this video, we break down what every RP patient, family member, and advocate needs to know — with clarity, honesty, and hope.
 
Part of our AI Tools for RP Kids & Education series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:11 RP in Kids & School
0:27 Why It Matters
0:44 RP in Kids & School
0:57 The Emotional Impact
1:13 Coping Strategies
1:28 Real Challenges
1:47 Real-Life Examples
2:06 Conclusion & Call to A...', 'RP Basics & Awareness', 'General', '2025-11-20 05:01:03', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('UkAKZP6ECyI', '👁️💚 Keeping an Eye on My Kid – Light, Movement, and Connecti... | Retinitis Pigmentosa & Vision Loss', '', 'RP Basics & Awareness', 'General', '2025-11-03 15:00:53', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('2iLxJFx8M48', 'I Can''t See My Child, But I Feel Every Moment | Retinitis Pigmentosa & Vision Loss', '', 'RP Basics & Awareness', 'General', '2025-11-03 06:00:02', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('COw2UvAUfMs', '🌟 The Art of Movement – Mastering Confidence with RP 👁️💚', '', 'RP Basics & Awareness', 'General', '2025-11-02 06:30:07', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('ZMS8VFGI6N0', 'The Secret to Moving Gracefully When You Can''t See | Retinitis Pigmentosa & Vision Loss', '', 'RP Basics & Awareness', 'General', '2025-11-02 06:00:33', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('tAodAQE-iUw', '🌙 The Shadow Step Principle – Seeing Through Others’ Movements 👁️✨', '', 'RP Basics & Awareness', 'General', '2025-11-01 05:01:03', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('qXGh6wcv_IQ', 'The Shadow Step Principle – Seeing Through Others’ Movements | Retinitis Pigmentosa & Vision Loss', '', 'RP Basics & Awareness', 'General', '2025-11-01 01:39:21', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('2SM_79xLJJc', 'The Waiting Game – Turning Observation into Confidence | Living with Retinitis Pigmentosa (RP)', '', 'RP Basics & Awareness', 'General', '2025-10-31 14:00:06', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('2RvrPgTGcKY', 'The Waiting Game – Turning Observation into Confidence | Living with Retinitis Pigmentosa (RP)', 'You walk into a service center, maybe it''s a bank, a telecom office, or a government department.
You''ve got your token in hand.
 
Part of our Living with RP: Daily Life & Emotions series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:17 The First Signs
0:34 Why It Matters
0:43 How It Affects Daily Life
0:49 The Emotional Impact
0:55 Coping Strategies
1:02 Practical Tips
1:18 Tools & Technology
1:43 Conclusion & Call to Action
 
This video is part of the Living with RP...', 'RP Basics & Awareness', 'General', '2025-10-31 13:00:07', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('WFMt-v71o44', 'The Office Entrance – Mastering the First Seconds | Living with Retinitis Pigmentosa (RP)', '', 'RP Basics & Awareness', 'General', '2025-10-30 05:00:38', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('sf3zBeFzF4w', 'You Won''t Believe What Happens in the First Seconds of Entering a Room with RP', 'You walk into a bank or maybe it''s a government office, a post service, a clinic or anywhere with fluorescent lights and polished floors.
You step through the door and suddenly your eyes need a few seconds to adjust.
 
Part of our Living with RP: Daily Life & Emotions series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:25 The First Signs
0:40 Why It Matters
0:54 How It Affects Daily Life
1:11 The Emotional Impact
1:24 Coping Strategies
1:35 Daily Life with RP
1:49 C...', 'RP Basics & Awareness', 'General', '2025-10-30 04:01:11', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('LnCJprfpouU', 'The Elevator Moment – The Power of Subtle Tools | Living Smart with Retinitis Pigmentosa (RP)', '', 'RP Basics & Awareness', 'General', '2025-10-29 14:00:47', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('pobGmegMs2Y', 'What Happens When You Can''t See the Elevator Buttons? (RP Solution)', 'What Happens When You Can''t See the Elevator Buttons? (RP Solution). In this video, we break down what every RP patient, family member, and advocate needs to know — with clarity, honesty, and hope.
 
Part of our Living with RP: Daily Life & Emotions series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:10 The First Signs
0:20 Why It Matters
0:32 How It Affects Daily Life
0:44 The Emotional Impact
0:58 Coping Strategies
1:05 Practical Tips
1:18 Daily Life with RP
1:43...', 'RP Basics & Awareness', 'General', '2025-10-29 12:01:52', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('PF-ALrP5vZQ', 'The Elevator Moment – A Powerful RP Story About Confidence in Silence', '', 'RP Basics & Awareness', 'General', '2025-10-28 11:01:00', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('I-JZRURQTWw', 'She Can''t See the Buttons, But She Never Gives Up | RP Story', 'She Can''t See the Buttons, But She Never Gives Up | RP Story. In this video, we break down what every RP patient, family member, and advocate needs to know — with clarity, honesty, and hope.
 
Part of our Living with RP: Daily Life & Emotions series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:09 The First Signs
0:16 Real Challenges
0:28 How It Affects Daily Life
0:33 The Emotional Impact
0:43 Coping Strategies
0:58 Practical Tips
1:04 Real-Life Examples
1:09 Treatm...', 'RP Basics & Awareness', 'General', '2025-10-28 10:00:28', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('4HkRnVeJ3Ko', '🌅 Why You Need the Hope-Horizon Tracker in Your RP Journey | Turning Awareness into Empowerment', '', 'RP Basics & Awareness', 'General', '2025-10-27 12:00:18', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('_N1zHAAu7ck', 'Why You Need the Hope-Horizon Tracker in Your RP Journey | Turning Awareness into Empowerment', '', 'RP Basics & Awareness', 'General', '2025-10-27 11:01:08', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('HMTPyJcXSg4', '🌅 Why You Need the Hope-Horizon Tracker in Your RP Journey', '', 'RP Basics & Awareness', 'General', '2025-10-26 06:20:00', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('45PPpXVfr1w', 'What If You Could Track Your RP Progress? Meet the Hope-Horizon Tracker', 'What If You Could Track Your RP Progress? Meet the Hope-Horizon Tracker. In this video, we break down what every RP patient, family member, and advocate needs to know — with clarity, honesty, and hope.
 
Part of our Hope-Horizon Tracker & RP Tools series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:21 The First Signs
0:30 How RP Affects the Retina
0:49 How It Affects Daily Life
1:01 Hope on the Horizon
1:25 Practical Tips & Strategies
1:38 Conclusion & Call to Actio...', 'RP Basics & Awareness', 'General', '2025-10-26 06:00:03', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('EJmCLO0LA5o', 'Stem Cell Therapy for RP: What You Need to Know', 'Stem Cell Therapy for RP: What You Need to Know. In this video, we break down what every RP patient, family member, and advocate needs to know — with clarity, honesty, and hope.
 
Part of our Stem Cell Research & Future Treatments series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:23 How RP Affects the Retina
0:42 Why It Matters
1:07 Treatment Landscape
1:31 Hope on the Horizon
1:41 Conclusion & Call to Action
 
This video is part of the Stem Cell Research & Future...', 'RP Basics & Awareness', 'General', '2025-10-25 06:00:12', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('3-88MNlyOds', '🧫 Stem Cell Therapy – Rebuilding Hope for RP Patients', '', 'RP Basics & Awareness', 'General', '2025-10-25 06:00:03', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('XJcOLP-vl6I', '🧠 Beyond the Retina – Neuralink and the Future of Brain-Computer Vision', '', 'RP Basics & Awareness', 'General', '2025-10-24 11:01:07', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('Yy2hyQPWm6o', 'Can We See Without Eyes? Neuralink''s Bold Vision for the Blind', 'Imagine a world where even if your eyes stop working, your brain could still see.
That''s the vision behind Neuralink, founded by Elon Musk, a project aiming to connect the human brain directly with computers, a link where information flows both ways, merging human thought...
 
Part of our Assistive Tech & Accessibility series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:31 How RP Affects the Retina
0:49 Why It Matters
1:15 How It Affects Daily Life
1:29 The Emotiona...', 'RP Basics & Awareness', 'General', '2025-10-24 10:01:06', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('vToK4d59_TY', '🧬 Tracking Gene Therapy – Luxturna and Beyond | The Future o... | Retinitis Pigmentosa & Vision Loss', '', 'RP Basics & Awareness', 'General', '2025-10-23 12:01:51', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('AJ9yVRDIGhg', 'Gene Therapy for Vision Loss: What You Need to Know', 'Gene Therapy for Vision Loss: What You Need to Know. In this video, we break down what every RP patient, family member, and advocate needs to know — with clarity, honesty, and hope.
 
Part of our Gene Therapies & Specific Treatments series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:19 The Genetic Basis
0:39 Daily Life with RP
0:58 How It Affects Daily Life
1:04 The Emotional Impact
1:32 The Genetic Basis
1:48 Practical Tips
1:58 Conclusion & Call to Action
 
This...', 'RP Basics & Awareness', 'General', '2025-10-23 11:00:28', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('d1iz_-Jh19g', 'The Future of RP Research: A New Era of Hope 👁️✨', '', 'RP Basics & Awareness', 'General', '2025-10-18 07:00:28', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('OByrQaus3nU', 'The Future of RP Research: Breakthroughs, Hope & What’s Next for Vision Restoration', 'When it comes to retinitis pigmentotosa RP, the future of research has never looked brighter.
For decades, RP was seen as a condition with very few answers.
 
Part of our Stem Cell Research & Future Treatments series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:15 Tools & Technology
0:33 Treatment Landscape
0:51 How It Affects Daily Life
0:59 Tools & Technology
1:18 Hope on the Horizon
1:52 Conclusion & Call to Action
 
This video is part of the Stem Cell Research &...', 'RP Basics & Awareness', 'General', '2025-10-18 06:30:12', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('EFaA1DLgE10', 'Living with Hope 💚 | Real Stories of Retinitis Pigmentosa (RP) Patients 👁️✨', '', 'RP Basics & Awareness', 'General', '2025-10-17 06:50:00', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('Q7P5GJFx6Xg', 'What It''s Really Like to Live with RP | Patient Stories That Will Inspire You', 'What It''s Really Like to Live with RP | Patient Stories That Will Inspire You. In this video, we break down what every RP patient, family member, and advocate needs to know — with clarity, honesty, and hope.
 
Part of our Living with RP: Daily Life & Emotions series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:21 Real Challenges
0:37 Why It Matters
0:58 Real Challenges
1:11 The Emotional Impact
1:29 Daily Life with RP
1:50 Conclusion & Call to Action
 
This video is...', 'RP Basics & Awareness', 'General', '2025-10-17 06:30:21', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('Ck97ecmRJLI', 'The Future of Eye Care: Innovations That Could Change Lives', 'Retinitis pigmentotosa RP is found in every corner of the world and so is the search for solutions.
From Europe to Asia, from North America to the Middle East, researchers, doctors and innovators are working tirelessly to improve life for patients and to move science closer to real treatments.
 
Part of our Stem Cell Research & Future Treatments series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:28 The Genetic Basis
0:48 Tools & Technology
1:05 Daily Life with RP
1...', 'RP Basics & Awareness', 'General', '2025-10-16 14:18:22', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('M1HU3XYqCgI', 'Global Innovations in Eye Care 🌍 | The Future of Vision is Here 👁️✨', '', 'RP Basics & Awareness', 'General', '2025-10-16 14:12:01', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('ArYb3ffRAMY', 'Stem Cell Research for RP: A New Era of Hope 🌱👁️', '', 'RP Basics & Awareness', 'General', '2025-10-15 11:12:11', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('ZFJlpYSRm8g', 'Stem Cell Research for RP: The Future of Vision Restoration', 'When it comes to retinitis pigmentotosa RP, one of the most exciting and hopeful areas of research is stem cell therapy.
While gene therapy works on fixing faulty genetic instructions, stem cell research takes a different approach, replacing the damaged cells themselves.
 
Part of our Stem Cell Research & Future Treatments series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:23 How RP Affects the Retina
0:52 Treatment Landscape
1:15 Hope on the Horizon
1:36 How RP Af...', 'RP Basics & Awareness', 'General', '2025-10-15 11:08:11', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('fB7-V19Q8ag', 'Clinical Trials for RP: The Path to Restoring Vision 👁️✨', '', 'RP Basics & Awareness', 'General', '2025-10-14 16:01:21', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('s4KqIlJiSJA', 'Clinical Trials for RP: How They Work & Why They Matter in Finding a Cure', 'When we hear about new treatments for retinitis pigmentotosa RP, one of the first questions is often how do these discoveries actually reach patients?
The answer lies in clinical trials.
 
Part of our Stem Cell Research & Future Treatments series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:17 Hope on the Horizon
0:31 How RP Affects the Retina
0:49 How It Affects Daily Life
0:57 The Emotional Impact
1:09 Hope on the Horizon
1:54 Conclusion & Call to Action
 
This vi...', 'RP Basics & Awareness', 'General', '2025-10-14 15:01:37', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('N7p9QRnW2UM', 'Smart Glasses & AI Tools: A New Hope for RP Patients 👓✨', '', 'RP Basics & Awareness', 'General', '2025-10-13 13:00:49', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('RYHd15qDH7E', 'Smart Glasses & AI Tools for the Visually Impaired | A Ray of Hope for RP Patients', 'Technology is opening new doors for people living with retinitis pigmentotosa.
While there''s still no cure, innovation is providing powerful tools that make daily life more manageable and in many ways more exciting.
 
Part of our Assistive Tech & Accessibility series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:21 Tools & Technology
0:34 Why It Matters
0:53 Daily Life with RP
1:13 Tools & Technology
1:25 Tools & Technology
1:46 Practical Tips
1:58 Conclusion & Call...', 'RP Basics & Awareness', 'General', '2025-10-13 06:30:22', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('bNIZ5WE49jI', 'Is Gene Therapy the FUTURE of RP Treatment?', '', 'RP Basics & Awareness', 'General', '2025-10-12 08:00:41', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('3ujviqdJx-8', 'Gene Therapy for RP: Hope, Progress, and What’s Next in Vision Restoration', 'Gene therapy is one of the most promising areas of research for RP.
When people hear the words retonitis pigmentotosa RP, one of the first questions is often, is there a cure?
 
Part of our Gene Therapies & Specific Treatments series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:20 Treatment Landscape
0:42 Why It Matters
0:54 How It Affects Daily Life
1:13 Hope on the Horizon
1:31 Treatment Landscape
1:50 Conclusion & Call to Action
 
This video is part of the Gene T...', 'RP Basics & Awareness', 'General', '2025-10-12 08:00:09', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('AANQ2XOkgHM', 'Finding Strength Through Community | RP Support Network 💙', '', 'RP Basics & Awareness', 'General', '2025-10-11 15:05:00', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('aXX94MwXPbc', 'You''re Not Alone: Finding Strength in the RP Community', 'You''re Not Alone: Finding Strength in the RP Community. In this video, we break down what every RP patient, family member, and advocate needs to know — with clarity, honesty, and hope.
 
Part of our Family, Support & Community series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:17 Raising Awareness
0:26 Daily Life with RP
0:45 Raising Awareness
0:56 The Emotional Impact
1:17 Coping Strategies
1:30 Conclusion & Call to Action
 
This video is part of the Family, Suppo...', 'RP Basics & Awareness', 'General', '2025-10-11 15:00:02', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('VZE5Z2OyWhI', 'Top Apps & Accessibility Features Every RP Patient Should Try', 'For people living with retinitis pigmentotosa or RP, a smartphone is more than just a device.
It can be a lifeline.
 
Part of our Assistive Tech & Accessibility series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:13 Tools & Technology
0:23 Why It Matters
0:39 Tools & Technology
0:51 The Emotional Impact
1:34 Conclusion & Call to Action
 
This video is part of the Assistive Tech & Accessibility series on RP Beyond Limits, a channel built for anyone living with retini...', 'RP Basics & Awareness', 'General', '2025-10-10 06:00:28', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('O51B7UkAsww', 'Top Accessibility Apps for RP & Low Vision Users 👁️📱', '', 'RP Basics & Awareness', 'General', '2025-10-10 06:00:20', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('xXjQYF06WIc', 'What RP Patients Want You to Know About the White Cane', 'For people living with retinitis pigmentotosa or RP, mobility is one of the biggest daily challenges.
Crowded streets, dim hallways, or unfamiliar places can quickly become overwhelming.
 
Part of our Assistive Tech & Accessibility series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:20 The First Signs
0:29 Why It Matters
0:45 Tools & Technology
1:05 The Emotional Impact
1:18 The Emotional Impact
1:38 Conclusion & Call to Action
 
This video is part of the Assistive...', 'RP Basics & Awareness', 'General', '2025-10-09 06:59:00', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('SkrspIRr_0s', 'Mobility Training & White Cane Basics: Gaining Confidence with RP 🦯', '', 'RP Basics & Awareness', 'General', '2025-10-09 06:00:22', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('elKxriw4ygM', 'How Families Can Support Loved Ones with RP 💙 | Living with Retinitis Pigmentosa', '', 'RP Basics & Awareness', 'General', '2025-10-08 06:00:35', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('n61R-E0POCo', 'RP Doesn''t Have to Be Faced Alone: Family Support Tips', 'Living with retinitis pigmentotosa or RP can feel overwhelming at times.
But one thing makes a huge difference.
 
Part of our Family, Support & Community series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:13 Raising Awareness
0:28 Why It Matters
0:42 How It Affects Daily Life
0:52 The Emotional Impact
1:05 The Emotional Impact
1:17 Daily Life with RP
1:35 Conclusion & Call to Action
 
This video is part of the Family, Support & Community series on RP Beyond Limits,...', 'RP Basics & Awareness', 'General', '2025-10-08 05:00:54', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('7kWUSbq9uHo', 'Eye Health Tips You Need 👁️ | Nutrition & Lifestyle for Better Vision', '', 'RP Basics & Awareness', 'General', '2025-10-07 07:10:00', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('aDx9W1dORZs', 'Protect Your Vision Naturally: Nutrition & Lifestyle Tips for RP Patients', 'Can diet and lifestyle really make a difference for people living with retinitis pigmentotosa?
The answer is yes.
 
Part of our Patient Stories & Real Lives series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:19 The First Signs
0:31 Why It Matters
0:49 How It Affects Daily Life
1:00 The Emotional Impact
1:15 Coping Strategies
1:36 Practical Tips
1:48 Conclusion & Call to Action
 
This video is part of the Patient Stories & Real Lives series on RP Beyond Limits, a ch...', 'RP Basics & Awareness', 'General', '2025-10-06 19:00:00', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('qU115nmEoVs', 'Assistive Tech for RP: What You Need to Know!', 'For people living with retinitis pigmentotosa or RP, technology has become more than just a convenience.
It''s truly a lifeline.
 
Part of our Assistive Tech & Accessibility series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:13 The First Signs
0:26 Daily Life with RP
0:38 How It Affects Daily Life
0:55 Tools & Technology
1:01 Tools & Technology
1:48 Conclusion & Call to Action
 
This video is part of the Assistive Tech & Accessibility series on RP Beyond Limits, a c...', 'RP Basics & Awareness', 'General', '2025-10-06 15:01:36', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('ReYfJ37F0ps', 'Top Tech Tools for the Visually Impaired | Assistive Tech Made Simple', '', 'RP Basics & Awareness', 'General', '2025-10-06 15:01:00', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('g-zu1riHymc', 'Living with Low Vision? Watch This for RP Life Hacks', 'Living with retinitis, pigmentotosa or RP means that even simple daily tasks can sometimes feel like obstacles.
But the good news is small tricks and thoughtful adjustments can make a big difference in making life easier, safer, and less stressful.
 
Part of our Living with RP: Daily Life & Emotions series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:23 The First Signs
0:41 Why It Matters
0:52 How It Affects Daily Life
1:06 Daily Life with RP
1:22 Real Challenges
1:...', 'RP Basics & Awareness', 'General', '2025-10-05 15:01:08', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('PhvkjZG9shU', 'Life Hacks for RP Patients | Simple Tips for Daily Independence', '', 'RP Basics & Awareness', 'General', '2025-10-05 14:00:40', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('R0wtGCLBfik', 'Breaking the Myths: RP Isn''t Rare, It''s Misunderstood', 'Breaking the Myths: RP Isn''t Rare, It''s Misunderstood. In this video, we break down what every RP patient, family member, and advocate needs to know — with clarity, honesty, and hope.
 
Part of our Living with RP: Daily Life & Emotions series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:14 The First Signs
0:29 Why It Matters
0:45 Daily Life with RP
1:07 Tools & Technology
1:26 Raising Awareness
1:48 Conclusion & Call to Action
 
This video is part of the Living with...', 'RP Basics & Awareness', 'General', '2025-10-04 15:00:56', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('FgQsKzb-TQY', 'Myths About Retinitis Pigmentosa (RP) 👁️ | What People Get Wrong', '', 'RP Basics & Awareness', 'General', '2025-10-04 14:30:19', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('Qkkg5Hm97LY', 'What It''s Like to Lose Independence to RP', 'What It''s Like to Lose Independence to RP. In this video, we break down what every RP patient, family member, and advocate needs to know — with clarity, honesty, and hope.
 
Part of our Living with RP: Daily Life & Emotions series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:21 Real Challenges
0:40 Why It Matters
1:05 Daily Life with RP
1:22 Real Challenges
1:35 Tools & Technology
1:52 Family & Support
2:09 Conclusion & Call to Action
 
This video is part of the Liv...', 'RP Basics & Awareness', 'General', '2025-10-03 15:00:52', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('OGOqTynKCC4', 'How RP Affects Independence | Life with Retinitis Pigmentosa', '', 'RP Basics & Awareness', 'General', '2025-10-03 15:00:42', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('vFq13l_B07o', 'Living with RP: The Daily Battle in School and Career', 'Living with RP: The Daily Battle in School and Career. In this video, we break down what every RP patient, family member, and advocate needs to know — with clarity, honesty, and hope.
 
Part of our Living with RP: Daily Life & Emotions series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:11 Daily Life with RP
0:26 Why It Matters
0:45 How It Affects Daily Life
0:57 Raising Awareness
1:13 Family & Support
1:34 Conclusion & Call to Action
 
This video is part of the Liv...', 'RP Basics & Awareness', 'General', '2025-10-02 16:01:48', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('EB50CyjRuM4', 'Education & Career Barriers of Retinitis Pigmentosa (RP) 💼📚', '', 'RP Basics & Awareness', 'General', '2025-10-02 15:00:34', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('kX6mbpEi-wY', 'Don''t Ignore the Mental Side of Vision Loss | Living with RP', 'Don''t Ignore the Mental Side of Vision Loss | Living with RP. In this video, we break down what every RP patient, family member, and advocate needs to know — with clarity, honesty, and hope.
 
Part of our Living with RP: Daily Life & Emotions series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:18 Daily Life with RP
0:30 Real Challenges
0:45 Raising Awareness
0:55 Tools & Technology
1:07 Coping Strategies
1:21 The Emotional Impact
1:33 Raising Awareness
1:56 Conclusi...', 'RP Basics & Awareness', 'General', '2025-10-01 15:01:22', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('8joK_vzeZ5I', 'Mental Health & Emotional Struggles of Retinitis Pigmentosa (RP) 💙', '', 'RP Basics & Awareness', 'General', '2025-10-01 14:00:13', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('-f8fsSfvAaI', 'RP and Family: Why Support Matters More Than You Think', 'Retinitis pigmentotosa doesn''t just affect how people see the world.
It also affects how they connect with the people in it.
 
Part of our Family, Support & Community series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:17 The First Signs
0:36 Why It Matters
0:55 Real Challenges
1:10 The Emotional Impact
1:25 Coping Strategies
1:40 Daily Life with RP
2:11 Conclusion & Call to Action
 
This video is part of the Family, Support & Community series on RP Beyond Limits, a...', 'RP Basics & Awareness', 'General', '2025-09-30 19:00:01', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('r0mZwsfO1_A', 'Social & Family Life with Retinitis Pigmentosa | Invisible Challenges 💙', '', 'RP Basics & Awareness', 'General', '2025-09-30 18:31:04', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('mkvU8zUPE6w', 'You Won''t Believe What RP Feels Like at Night', 'When the sun goes down, most people simply switch on a light, step outside, or carry on with their evening.
But for someone living with retinitis pigmentotosa or RP, nightfall brings their toughest challenge, moving safely in the dark.
 
Part of our Living with RP: Daily Life & Emotions series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:22 The First Signs
0:35 Why It Matters
0:51 How It Affects Daily Life
1:09 The Emotional Impact
1:18 Daily Life with RP
1:28 Tools...', 'RP Basics & Awareness', 'General', '2025-09-29 19:00:42', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('9Cvvn2M7JIQ', 'Mobility Challenges in the Dark | Living with Retinitis Pigmentosa (RP)', '', 'RP Basics & Awareness', 'General', '2025-09-29 19:00:08', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('4XYiaLPcEZs', 'Living with RP: The Hidden Struggles You Never See', 'Living with RP: The Hidden Struggles You Never See. In this video, we break down what every RP patient, family member, and advocate needs to know — with clarity, honesty, and hope.
 
Part of our Living with RP: Daily Life & Emotions series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:18 Daily Life with RP
0:28 Real Challenges
0:45 Daily Life with RP
0:53 The Emotional Impact
1:09 Coping Strategies
1:19 Practical Tips
1:43 Conclusion & Call to Action
 
This video is...', 'RP Basics & Awareness', 'General', '2025-09-28 21:00:07', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('9bc0g52xd1I', 'Everyday Struggles of Retinitis Pigmentosa (RP) Patients | Hidden Challenges', '', 'RP Basics & Awareness', 'General', '2025-09-28 19:00:14', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('So5-o9lQBt8', 'Emotional Impact of Retinitis Pigmentosa (RP) | What Patients Feel', '', 'RP Basics & Awareness', 'General', '2025-09-27 15:00:49', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('wRE5liYWm2g', 'Mobility & Independence: The Biggest Challenge for RP Patients', '', 'RP Basics & Awareness', 'General', '2025-09-26 16:02:02', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('0VH3I7rO1RE', 'Everyday Struggles of Retinitis Pigmentosa (RP) Patients', '', 'RP Basics & Awareness', 'General', '2025-09-25 15:30:00', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('YCa6HmY-5dU', 'Living with an Invisible Disability: Understanding Retinitis Pigmentosa (RP)', '', 'RP Basics & Awareness', 'General', '2025-09-24 14:38:21', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('4XrU2BbFBHY', 'Retinitis Pigmentosa Explained: Rare Eye Disease Affecting Millions Worldwide', '', 'RP Basics & Awareness', 'General', '2025-09-23 17:00:07', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('gWfI5W9QIhs', 'Night Blindness Explained: Early Sign of Retinitis Pigmentosa (RP)', '', 'RP Basics & Awareness', 'General', '2025-09-23 15:01:20', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('NQN1t42Cfig', 'What is Retinitis Pigmentosa? Causes, Symptoms & Support for RP Awareness', '', 'RP Basics & Awareness', 'General', '2025-09-23 14:00:42', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('dWYzCPvxS3I', 'The Emotional Side of RP No One Talks About', 'The Emotional Side of RP No One Talks About. In this video, we break down what every RP patient, family member, and advocate needs to know — with clarity, honesty, and hope.
 
Part of our Living with RP: Daily Life & Emotions series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:13 The Emotional Impact
0:33 Real Challenges
0:57 Raising Awareness
1:12 Raising Awareness
1:30 Coping Strategies
1:43 Real Challenges
2:16 Conclusion & Call to Action
 
This video is part of...', 'RP Basics & Awareness', 'General', '2025-09-22 15:00:13', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('x4P_fujWfKI', 'Living with RP: The Fear of Going Out at Night', 'For people living with retinitis pigmentotosa or RP, the hardest challenge isn''t just losing vision, it''s losing immance.
When the sun sets, the world doesn''t just get dimmer, it turns into an obstacle course.
 
Part of our Living with RP: Daily Life & Emotions series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:24 The First Signs
0:43 The Emotional Impact
1:03 How It Affects Daily Life
1:14 Hope on the Horizon
1:26 Raising Awareness
1:37 Conclusion & Call to Action...', 'RP Basics & Awareness', 'General', '2025-09-22 10:40:50', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('yudQaHeSurA', 'Living with RP: The Struggles They Don''t Tell You', 'Living with RP: The Struggles They Don''t Tell You. In this video, we break down what every RP patient, family member, and advocate needs to know — with clarity, honesty, and hope.
 
Part of our Living with RP: Daily Life & Emotions series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:14 The First Signs
0:35 How RP Affects the Retina
1:03 How It Affects Daily Life
1:19 The Emotional Impact
1:32 The Emotional Impact
1:49 Practical Tips
2:09 Raising Awareness
2:30 Concl...', 'RP Basics & Awareness', 'General', '2025-09-19 13:32:47', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('KqPrRLzeLR8', 'Why RP Awareness Matters More Than You Think', 'Not all disabilities are visible and retinitis pigmentotosa or RP is a powerful example of that.
From the outside, someone living with RP may look completely fine.
 
Part of our RP Basics & Awareness series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:21 The First Signs
0:36 Why It Matters
0:55 Daily Life with RP
1:13 The Genetic Basis
1:27 Raising Awareness
1:44 Conclusion & Call to Action
 
This video is part of the RP Basics & Awareness series on RP Beyond Limits...', 'RP Basics & Awareness', 'General', '2025-09-18 15:00:41', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('f7D13YbuM1o', 'Why RP is a Rare but Global Condition', 'Retinitis pigmentotosa or RP is often called a rare condition but in reality it affects people all over the world.
What makes it unique is that it''s genetic.
 
Part of our RP Basics & Awareness series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:19 Daily Life with RP
0:37 Why It Matters
0:56 Real Challenges
1:11 The Emotional Impact
1:33 Real Challenges
1:43 Conclusion & Call to Action
 
This video is part of the RP Basics & Awareness series on RP Beyond Limits, a c...', 'RP Basics & Awareness', 'General', '2025-09-17 23:00:51', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('ey1FvDdlZ7g', 'The First Sign of RP You Can''t Ignore', 'Have you ever wondered why some people just can''t see well in the dark even when there''s still some light around?
For many, this isn''t just poor eyesight.
 
Part of our RP Basics & Awareness series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:24 Early Signs & Symptoms
0:40 Why It Matters
0:50 Daily Life with RP
1:11 The Emotional Impact
1:19 Daily Life with RP
1:35 Key Takeaways
1:47 Conclusion & Call to Action
 
This video is part of the RP Basics & Awareness serie...', 'RP Basics & Awareness', 'General', '2025-09-16 19:00:39', 1, 'active');
INSERT IGNORE INTO `videos` (youtube_id, title, description, playlist, topic_category, published_at, is_featured, status) VALUES ('zwc46ZeuIy8', 'What Is Retinitis Pigmentosa? The Rare Eye Disease Causing Vision Loss', 'Have you ever struggled to see at night or noticed your vision slowly narrowing over time?
For some people, this isn''t just aging.
 
Part of our RP Basics & Awareness series on RP Beyond Limits.
 
Topics covered in this video:
 
0:00 Introduction
0:14 The First Signs
0:24 Early Signs & Symptoms
0:31 How It Affects Daily Life
0:36 The Emotional Impact
0:42 Real Challenges
1:06 Conclusion & Call to Action
 
This video is part of the RP Basics & Awareness series on RP Beyond Limits, a channel built...', 'RP Basics & Awareness', 'General', '2025-09-15 17:41:57', 1, 'active');