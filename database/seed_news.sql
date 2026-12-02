INSERT IGNORE INTO categories (name, description) VALUES
('Reviews', 'Game reviews and opinions'),
('Announcements', 'Official news and updates from Playshelf'),
('Industry', 'Studios, publishers and market trends'),
('Guides', 'Tips for getting the most out of your library');

INSERT INTO news (author_id, category_id, title, summary, content, status, published_at) VALUES
((SELECT id FROM users WHERE role_id = 4 ORDER BY id LIMIT 1),
 (SELECT id FROM categories WHERE name = 'Reviews'),
 'Why short games can be the best games',
 'A look at why a few focused hours can be more memorable than a hundred-hour adventure.',
 '<p>Long games have their place, but a short game often leaves a stronger impression. It respects your time, gives every scene a purpose and rarely outstays its welcome.</p><h2>What makes them work</h2><ul><li>A clear goal from the first minute</li><li>No filler between the important moments</li><li>An ending that feels earned</li></ul><p>If your backlog keeps growing, try adding a short game to your Playing list. Finishing it gives a real sense of progress.</p>',
 'published', NOW() - INTERVAL 1 DAY),

((SELECT id FROM users WHERE role_id = 4 ORDER BY id LIMIT 1),
 (SELECT id FROM categories WHERE name = 'Announcements'),
 'Welcome to Playshelf',
 'Playshelf is a place to organise the games you own, want to play and have finished.',
 '<p>Welcome! Playshelf helps you keep track of your video game library in one place.</p><p>To get started, create an account, search for a game and add it to your Wishlist, Playing or Completed list. You can rate games and log your hours whenever you like.</p>',
 'published', NOW() - INTERVAL 2 DAY),

((SELECT id FROM users WHERE role_id = 4 ORDER BY id LIMIT 1),
 (SELECT id FROM categories WHERE name = 'Guides'),
 'How to organise your game library',
 'Three simple habits that keep your collection manageable.',
 '<p>A big library is only useful if you can find what you want to play. These three habits help:</p><ol><li><strong>Set a status for every game.</strong> Use Wishlist for games you have not started, Playing for the ones you are in, and Completed for the ones you have finished.</li><li><strong>Log your hours.</strong> Even rough estimates make it easier to see where your time goes.</li><li><strong>Rate what you finish.</strong> Your own ratings are more useful to you than an average score.</li></ol>',
 'published', NOW() - INTERVAL 3 DAY),

((SELECT id FROM users WHERE role_id = 4 ORDER BY id LIMIT 1),
 (SELECT id FROM categories WHERE name = 'Industry'),
 'Independent studios and the value of small teams',
 'Small teams often take creative risks that larger studios avoid.',
 '<p>Independent developers work with small budgets and small teams, which forces them to focus on one strong idea.</p><p>That focus often shows in the final product: distinctive art styles, unusual mechanics and stories that stay with players long after the credits roll.</p>',
 'published', NOW() - INTERVAL 4 DAY),

((SELECT id FROM users WHERE role_id = 4 ORDER BY id LIMIT 1),
 (SELECT id FROM categories WHERE name = 'Reviews'),
 'Notes on a platformer I am still working through',
 'Unfinished draft, not visible to visitors.',
 '<p>Draft notes. This article should not appear on the public news page, on the home page or in the API.</p>',
 'draft', NULL),

((SELECT id FROM users WHERE role_id = 4 ORDER BY id LIMIT 1),
 (SELECT id FROM categories WHERE name = 'Announcements'),
 'Planned features for the next update',
 'Draft list of features still under review.',
 '<p>Draft list of ideas. Not ready for publication.</p>',
 'draft', NULL);