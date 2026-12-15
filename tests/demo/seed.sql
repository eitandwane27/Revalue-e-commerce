INSERT INTO users(id,Full_name,E_mail,Pass,F_name,L_name,number,country,address,role) VALUES
(1,'Ana Test','ana@test.local','PASSHASH','Ana','Test','09123456789','PH','Sample','customer'),
(2,'Ben Test','ben@test.local','PASSHASH','Ben','Test','09123456789','PH',NULL,'customer'),
(3,'Admin Test','admin@test.local','PASSHASH','Admin','Test','09123456789','PH',NULL,'admin');
INSERT INTO cart(id,user_id,product_id,size) VALUES(106,1,107,'L');
INSERT INTO orders(id,user_id,total_amount,status,product_names,product_images,product_sizes,product_prices,shipping_address) VALUES(1,1,100,'Delivered','Sample','1.jpg','M','100','Sample');
