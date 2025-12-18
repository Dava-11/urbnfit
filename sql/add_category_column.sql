-- Add category column to products table
ALTER TABLE products 
ADD COLUMN category ENUM('men', 'women', 'kids', 'unisex') DEFAULT 'unisex' AFTER image;

-- Update existing products with appropriate categories based on their titles
UPDATE products SET category = 'men' WHERE title LIKE '%Male%' OR title LIKE '%Men%' OR title LIKE '%Hoodie%' OR title LIKE '%Crewneck%';
UPDATE products SET category = 'women' WHERE title LIKE '%Female%' OR title LIKE '%Women%' OR title LIKE '%Ladies%';
UPDATE products SET category = 'kids' WHERE title LIKE '%Kids%' OR title LIKE '%Children%' OR title LIKE '%Boy%' OR title LIKE '%Girl%';

-- For the current products in the database:
UPDATE products SET category = 'men' WHERE id = 1; -- URBNFIT Zone Hoodie Black
UPDATE products SET category = 'women' WHERE id = 2; -- URBNFIT Female Hoodie Black  
UPDATE products SET category = 'men' WHERE id = 3; -- URBNFIT BOXY Hoodie Black
UPDATE products SET category = 'unisex' WHERE id = 4; -- URBNFIT Basic White Crewneck T-Shirt
