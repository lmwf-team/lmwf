CREATE OR REPLACE VIEW v_item_visible AS
SELECT * FROM e_item WHERE item_is_visible AND item_name NOT LIKE '%draft%';
