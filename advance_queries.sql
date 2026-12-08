-- 1. INNER JOIN (Owner ar tar Pet er list)
SELECT u.full_name AS Owner_Name, p.pet_name AS Pet_Name, p.species
FROM users u
INNER JOIN pets p ON u.user_id = p.owner_id;

-- 2. LEFT JOIN (Jei user der kono pet nai tader o dekhabe)
SELECT u.full_name AS User_Name, p.pet_name
FROM users u
LEFT JOIN pets p ON u.user_id = p.owner_id;

-- 3. GROUP BY & HAVING (Kon service theke koto income holo, 1000 takar beshi)
SELECT s.service_name, SUM(bs.unit_price) AS Total_Revenue
FROM services s
JOIN booking_services bs ON s.service_id = bs.service_id
GROUP BY s.service_name
HAVING Total_Revenue > 1000;

-- 4. SUBQUERY (Jei user er ekadhik pet ache)
SELECT full_name FROM users 
WHERE user_id IN (
    SELECT owner_id FROM pets GROUP BY owner_id HAVING COUNT(pet_id) > 1
);

-- 5. SUBQUERY 2 (Average er theke beshi price er service)
SELECT service_name, price FROM services
WHERE price > (SELECT AVG(price) FROM services);