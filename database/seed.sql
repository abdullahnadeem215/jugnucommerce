INSERT INTO categories (id, name, slug, description) VALUES
(1, 'Phones', 'phones', 'Smartphones for every budget'),
(2, 'Laptops & Tablets', 'computers', 'Work, study and creativity'),
(3, 'Audio', 'audio', 'Headphones, earbuds and speakers'),
(4, 'Wearables', 'wearables', 'Watches and fitness trackers'),
(5, 'Home & Kitchen', 'home', 'Thoughtful everyday essentials'),
(6, 'Fashion', 'fashion', 'Comfortable style for every day'),
(7, 'Gaming', 'gaming', 'Gear up for play'),
(8, 'Accessories', 'accessories', 'Useful extras for your devices')
ON CONFLICT (id) DO NOTHING;

INSERT INTO users (id, name, email, password_hash, role) VALUES
(1, 'Ayesha Khan', 'ayesha@example.com', '$2y$12$Rf.CRGdEYHLCjD7o0RbpBuxj60yNHXZSRhfK8ENEHaN4HcimJL28K', 'customer'),
(2, 'Hamza Ali', 'hamza@example.com', '$2y$12$Rf.CRGdEYHLCjD7o0RbpBuxj60yNHXZSRhfK8ENEHaN4HcimJL28K', 'customer'),
(3, 'Store Admin', 'admin@example.com', '$2y$12$O1t8j2ROulh4N72u6z5ng.968bhVCBpHrg.MKQtFofUqWLG4FIqr.', 'admin')
ON CONFLICT (email) DO NOTHING;

INSERT INTO products (id, category_id, name, brand, price, stock, description, specs, image_url) VALUES
(1,1,'Nova X5 5G','Nova',27999,18,'A bright AMOLED display and all-day battery in a smooth 5G phone.','{"display":"6.6 inch AMOLED","memory":"8 GB / 128 GB","battery":"5000 mAh","network":"5G"}','https://images.unsplash.com/photo-1511707267537-b85faf0002fc?auto=format&fit=crop&w=900&q=80'),
(2,1,'PixelWave A3','PixelWave',34999,12,'A clean, responsive phone with a capable camera and vivid display.','{"display":"6.4 inch OLED","memory":"8 GB / 128 GB","camera":"50 MP","battery":"4600 mAh"}','https://images.unsplash.com/photo-1598327105666-5b89351aff97?auto=format&fit=crop&w=900&q=80'),
(3,1,'Orbit M12','Orbit',18999,25,'Reliable everyday performance, a large screen and dependable battery life.','{"display":"6.7 inch LCD","memory":"6 GB / 128 GB","battery":"5000 mAh","network":"4G"}','https://images.unsplash.com/photo-1512499617640-c74ae3a79d37?auto=format&fit=crop&w=900&q=80'),
(4,1,'Zenith Pro 5G','Zenith',52999,9,'A premium camera system and fast charging in an elegant flagship design.','{"display":"6.7 inch AMOLED","memory":"12 GB / 256 GB","camera":"50 MP triple","battery":"4800 mAh"}','https://images.unsplash.com/photo-1592899677977-9c10ca588bbd?auto=format&fit=crop&w=900&q=80'),
(5,1,'Pocket One Lite','Pocket',12999,30,'A friendly-priced phone for messaging, video and daily essentials.','{"display":"6.5 inch LCD","memory":"4 GB / 64 GB","battery":"5000 mAh","network":"4G"}','https://images.unsplash.com/photo-1598327105666-5b89351aff97?auto=format&fit=crop&w=900&q=80'),
(6,2,'AeroBook 14','Aero',89999,7,'A lightweight laptop for work and study with a crisp 14-inch display.','{"display":"14 inch FHD IPS","processor":"Core i5","memory":"16 GB / 512 GB SSD","weight":"1.4 kg"}','https://images.unsplash.com/photo-1496181133206-80ce9b88a853?auto=format&fit=crop&w=900&q=80'),
(7,2,'WorkMate 15','WorkMate',69999,11,'A capable everyday notebook with room for multitasking and files.','{"display":"15.6 inch FHD","processor":"Ryzen 5","memory":"16 GB / 512 GB SSD","weight":"1.8 kg"}','https://images.unsplash.com/photo-1517336714731-489689fd1ca8?auto=format&fit=crop&w=900&q=80'),
(8,2,'Slate Tab 11','Slate',42999,8,'A roomy tablet for reading, streaming and sketching on the go.','{"display":"11 inch 2K","memory":"8 GB / 128 GB","battery":"8000 mAh","connectivity":"Wi-Fi"}','https://images.unsplash.com/photo-1544244015-0df4b3ffc6b0?auto=format&fit=crop&w=900&q=80'),
(9,2,'CreatorBook 16','Aero',139999,4,'A powerful large-screen notebook built for creative workloads.','{"display":"16 inch QHD","processor":"Core i7","memory":"32 GB / 1 TB SSD","graphics":"RTX 4060"}','https://images.unsplash.com/photo-1496181133206-80ce9b88a853?auto=format&fit=crop&w=900&q=80'),
(10,2,'StudyTab Mini','Slate',22999,14,'A compact tablet for lessons, notes and entertainment.','{"display":"8.7 inch HD","memory":"4 GB / 64 GB","battery":"6000 mAh","connectivity":"Wi-Fi"}','https://images.unsplash.com/photo-1544244015-0df4b3ffc6b0?auto=format&fit=crop&w=900&q=80'),
(11,3,'CloudTune Pro Headphones','CloudTune',8999,20,'Comfortable wireless headphones with rich sound and noise reduction.','{"type":"Over-ear","battery":"40 hours","connectivity":"Bluetooth 5.3","noise_control":"Active"}','https://images.unsplash.com/photo-1505740420928-5e560c06d30e?auto=format&fit=crop&w=900&q=80'),
(12,3,'Buds Air 2','SoundNest',4999,32,'Pocket-sized wireless earbuds with a clear call microphone.','{"type":"In-ear","battery":"24 hours with case","connectivity":"Bluetooth 5.3","water_resistance":"IPX4"}','https://images.unsplash.com/photo-1606220945770-b5b6c2c55bf1?auto=format&fit=crop&w=900&q=80'),
(13,3,'Studio Bass Wired','SoundNest',2499,40,'Plug in and enjoy balanced, punchy sound for music and calls.','{"type":"Over-ear","connector":"3.5 mm","cable":"1.2 m","microphone":"Inline"}','https://images.unsplash.com/photo-1505740420928-5e560c06d30e?auto=format&fit=crop&w=900&q=80'),
(14,3,'BoomBox Go','Rhythm',7999,13,'A portable speaker with room-filling sound and splash resistance.','{"output":"20 W","battery":"14 hours","water_resistance":"IPX7","connectivity":"Bluetooth"}','https://images.unsplash.com/photo-1608043152269-423dbba4e7e1?auto=format&fit=crop&w=900&q=80'),
(15,3,'QuietPods Max','CloudTune',14999,6,'Long-wear comfort and focused listening for commutes and travel.','{"type":"Over-ear","battery":"50 hours","noise_control":"Adaptive ANC","connectivity":"Bluetooth 5.3"}','https://images.unsplash.com/photo-1546435770-a3e426bf472b?auto=format&fit=crop&w=900&q=80'),
(16,4,'PulseFit Watch S','PulseFit',9999,17,'Track movement, sleep and notifications with a bright color display.','{"display":"1.8 inch AMOLED","battery":"10 days","water_resistance":"5 ATM","sensors":"Heart rate, SpO2"}','https://images.unsplash.com/photo-1523275335684-37898b6baf30?auto=format&fit=crop&w=900&q=80'),
(17,4,'TimeLoop Classic','TimeLoop',6999,10,'A simple, polished smartwatch for useful daily health insights.','{"display":"1.4 inch LCD","battery":"7 days","water_resistance":"IP68","connectivity":"Bluetooth"}','https://images.unsplash.com/photo-1523275335684-37898b6baf30?auto=format&fit=crop&w=900&q=80'),
(18,4,'StepUp Band 3','PulseFit',3499,24,'A lightweight fitness band that keeps your daily goals in sight.','{"display":"1.1 inch AMOLED","battery":"12 days","water_resistance":"5 ATM","sensors":"Heart rate"}','https://images.unsplash.com/photo-1575311373937-040b8e1fd5b6?auto=format&fit=crop&w=900&q=80'),
(19,4,'RunTrack GPS','TrailTech',18999,5,'GPS training metrics and durable construction for outdoor runs.','{"display":"1.3 inch transflective","battery":"14 days","GPS":"Multi-band","water_resistance":"10 ATM"}','https://images.unsplash.com/photo-1523275335684-37898b6baf30?auto=format&fit=crop&w=900&q=80'),
(20,4,'KidsTime Connect','TimeLoop',5999,15,'A durable, easy-to-use watch made for young explorers.','{"display":"1.6 inch LCD","battery":"3 days","water_resistance":"IP67","features":"SOS, activity tracking"}','https://images.unsplash.com/photo-1575311373937-040b8e1fd5b6?auto=format&fit=crop&w=900&q=80'),
(21,5,'BrewEase Coffee Maker','BrewEase',6999,9,'Wake up to freshly brewed coffee with an easy-to-clean carafe.','{"capacity":"1.2 L","power":"900 W","features":"Keep warm, reusable filter","warranty":"1 year"}','https://images.unsplash.com/photo-1495474472287-4d71bcdd2085?auto=format&fit=crop&w=900&q=80'),
(22,5,'PureAir Mini Purifier','PureAir',11999,7,'A quiet room purifier with a multi-layer filter for everyday spaces.','{"coverage":"25 m2","filter":"HEPA H13","noise":"22 dB low","modes":"3"}','https://images.unsplash.com/photo-1585771724684-38269d6639fd?auto=format&fit=crop&w=900&q=80'),
(23,5,'ChefMate Blender','ChefMate',4999,16,'Blend smoothies and sauces with a sturdy jar and simple controls.','{"capacity":"1.5 L","power":"600 W","speeds":"3 + pulse","jar":"BPA-free"}','https://images.unsplash.com/photo-1570222094114-d054a817e56b?auto=format&fit=crop&w=900&q=80'),
(24,5,'WarmNest Kettle','WarmNest',2999,22,'A quick-boil electric kettle with automatic shut-off protection.','{"capacity":"1.7 L","power":"2200 W","material":"Stainless steel","safety":"Auto shut-off"}','https://images.unsplash.com/photo-1594213114663-d94db9b171e1?auto=format&fit=crop&w=900&q=80'),
(25,5,'HomeGlow Desk Lamp','HomeGlow',3499,19,'Adjustable warm-to-cool lighting for focused work or relaxed reading.','{"brightness":"5 levels","color_temperature":"3 modes","power":"USB-C","controls":"Touch"}','https://images.unsplash.com/photo-1507473885765-e6ed057f782c?auto=format&fit=crop&w=900&q=80'),
(26,6,'Everyday Canvas Backpack','Northline',3999,21,'A durable, roomy backpack with a padded sleeve for a laptop.','{"capacity":"22 L","material":"Recycled canvas","laptop_sleeve":"Up to 15 inch","water_resistance":"Water resistant"}','https://images.unsplash.com/photo-1553062407-98eeb64c6a62?auto=format&fit=crop&w=900&q=80'),
(27,6,'UrbanStep Sneakers','UrbanStep',5499,14,'Versatile everyday sneakers with a cushioned sole and breathable upper.','{"upper":"Mesh and synthetic","sole":"Rubber","closure":"Lace-up","fit":"Regular"}','https://images.unsplash.com/photo-1542291026-7eec264c27ff?auto=format&fit=crop&w=900&q=80'),
(28,6,'SoftWeave Hoodie','SoftWeave',3299,28,'A cozy cotton-blend layer made for relaxed everyday wear.','{"material":"Cotton blend","fit":"Relaxed","pockets":"Kangaroo","care":"Machine washable"}','https://images.unsplash.com/photo-1556821840-3a63f95609a7?auto=format&fit=crop&w=900&q=80'),
(29,6,'Classic Weekender','Northline',6499,8,'A neat carry-all bag with organized pockets for short trips.','{"capacity":"35 L","material":"Polyester","compartments":"5","strap":"Adjustable"}','https://images.unsplash.com/photo-1553062407-98eeb64c6a62?auto=format&fit=crop&w=900&q=80'),
(30,6,'Loom Cotton Tee','SoftWeave',1299,35,'A breathable cotton t-shirt with a comfortable everyday fit.','{"material":"100% cotton","fit":"Regular","neck":"Crew","care":"Machine washable"}','https://images.unsplash.com/photo-1521572163474-6864f9cf17ab?auto=format&fit=crop&w=900&q=80'),
(31,7,'GameBox Wireless Controller','GameBox',6999,12,'A comfortable wireless controller with responsive buttons and triggers.','{"connectivity":"Bluetooth","battery":"Rechargeable","compatibility":"PC, Android","features":"Vibration"}','https://images.unsplash.com/photo-1606813907291-d86efa9b94db?auto=format&fit=crop&w=900&q=80'),
(32,7,'Arcade Mechanical Keyboard','KeyForge',8999,9,'Tactile mechanical switches and a compact layout for play or work.','{"layout":"TKL","switches":"Tactile blue","backlight":"RGB","connectivity":"USB-C"}','https://images.unsplash.com/photo-1595225476474-87563907a212?auto=format&fit=crop&w=900&q=80'),
(33,7,'SwiftAim Gaming Mouse','KeyForge',4499,18,'A lightweight gaming mouse with adjustable sensitivity and side buttons.','{"sensor":"16000 DPI","buttons":"7 programmable","weight":"68 g","connectivity":"Wired"}','https://images.unsplash.com/photo-1527814050087-3793815479db?auto=format&fit=crop&w=900&q=80'),
(34,7,'PlayView 27 Monitor','Viewpoint',39999,4,'Smooth, detailed gameplay on a fast 27-inch QHD panel.','{"display":"27 inch QHD IPS","refresh_rate":"165 Hz","response_time":"1 ms","ports":"HDMI, DisplayPort"}','https://images.unsplash.com/photo-1527443224154-c4a3942d3acf?auto=format&fit=crop&w=900&q=80'),
(35,7,'GameSound Headset','Rhythm',5999,13,'A clear-sounding headset with a flip-to-mute microphone.','{"type":"Over-ear","connectivity":"3.5 mm / USB","microphone":"Flip-to-mute","compatibility":"PC, console"}','https://images.unsplash.com/photo-1599669454699-248893623440?auto=format&fit=crop&w=900&q=80'),
(36,8,'VoltCharge 30W Adapter','VoltCharge',1799,40,'A compact fast charger for compatible phones, tablets and accessories.','{"output":"30 W USB-C PD","ports":"1 x USB-C","safety":"Over-current protection","included":"Adapter"}','https://images.unsplash.com/photo-1583394838336-acd977736f90?auto=format&fit=crop&w=900&q=80'),
(37,8,'Flex USB-C Cable','VoltCharge',799,50,'A sturdy braided cable for charging and everyday data transfer.','{"length":"1.5 m","connector":"USB-C to USB-C","power":"Up to 100 W","material":"Braided nylon"}','https://images.unsplash.com/photo-1558618666-fcd25c85cd64?auto=format&fit=crop&w=900&q=80'),
(38,8,'ClearGuard Phone Case','Pocket',999,45,'A slim, clear case that helps protect a compatible phone from bumps.','{"material":"Flexible TPU","finish":"Clear","protection":"Raised edges","compatibility":"Universal fit by model"}','https://images.unsplash.com/photo-1601593346740-925612772716?auto=format&fit=crop&w=900&q=80'),
(39,8,'SnapMount Car Holder','RoadReady',1499,18,'Keep your phone visible and secure on the road with a simple air-vent mount.','{"mount":"Air vent","rotation":"360 degrees","grip":"One-hand release","compatibility":"Phones 4.7-7 inch"}','https://images.unsplash.com/photo-1617886322207-6f504e7472a5?auto=format&fit=crop&w=900&q=80'),
(40,8,'PowerBank 10000','VoltCharge',3999,11,'A pocket-friendly battery pack with USB-C charging and a clear status display.','{"capacity":"10000 mAh","output":"20 W","ports":"USB-C, USB-A","weight":"210 g"}','https://images.unsplash.com/photo-1609091839311-d5365f9ff1c5?auto=format&fit=crop&w=900&q=80')
ON CONFLICT (id) DO NOTHING;

INSERT INTO reviews (product_id, user_id, rating, body) VALUES
(1,1,5,'Great battery and the screen looks lovely.'),
(11,2,4,'Comfortable for long calls and music.'),
(21,1,5,'Easy to use and makes a good cup.')
ON CONFLICT (product_id, user_id) DO NOTHING;

INSERT INTO orders (id, user_id, status, total, payment_method, payment_status, shipping_address, items, created_at) VALUES
(1,1,'delivered',27999,'cod','pending','{"name":"Ayesha Khan","line1":"12 Garden Street","city":"Lahore","postal_code":"54000","phone":"03001234567"}',
 '[{"product_id":1,"name":"Nova X5 5G","price":27999,"quantity":1,"image_url":"https://images.unsplash.com/photo-1511707267537-b85faf0002fc?auto=format&fit=crop&w=900&q=80"}]',NOW()-INTERVAL '12 days'),
(2,2,'shipped',8999,'card','mock_authorized','{"name":"Hamza Ali","line1":"44 Lake Road","city":"Karachi","postal_code":"75000","phone":"03007654321"}',
 '[{"product_id":11,"name":"CloudTune Pro Headphones","price":8999,"quantity":1,"image_url":"https://images.unsplash.com/photo-1505740420928-5e560c06d30e?auto=format&fit=crop&w=900&q=80"}]',NOW()-INTERVAL '3 days')
ON CONFLICT (id) DO NOTHING;

SELECT setval(pg_get_serial_sequence('categories', 'id'), GREATEST((SELECT COALESCE(MAX(id), 1) FROM categories), 1));
SELECT setval(pg_get_serial_sequence('users', 'id'), GREATEST((SELECT COALESCE(MAX(id), 1) FROM users), 1));
SELECT setval(pg_get_serial_sequence('products', 'id'), GREATEST((SELECT COALESCE(MAX(id), 1) FROM products), 1));
SELECT setval(pg_get_serial_sequence('orders', 'id'), GREATEST((SELECT COALESCE(MAX(id), 1) FROM orders), 1));
