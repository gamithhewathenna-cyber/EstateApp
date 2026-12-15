-- Adds Good Leaf / Normal Leaf pricing to Factory Management.
--
-- factory_prices.price_per_kg keeps its meaning and is now labelled the
-- "Normal Leaf" price. good_leaf_price_per_kg is OPTIONAL (NULL = this month
-- only has one price, so good leaf is paid at the normal price).
--
-- factory_deliveries.good_leaf_weight is the part of factory_weight that was
-- graded as Good Leaf. NULL = delivery not split (whole weight is Normal
-- Leaf). Normal Leaf weight is never stored; it is always
-- factory_weight - good_leaf_weight, so the two can never disagree.
--
-- Revenue per delivery:
--   (factory_weight - good_leaf_weight) * price_per_kg
--   + good_leaf_weight * COALESCE(good_leaf_price_per_kg, price_per_kg)
--
-- Both columns are nullable with no default, so every existing price and
-- delivery keeps producing exactly the same revenue as before.
--
-- Run this once against the existing production database (e.g. via
-- phpMyAdmin) — it does NOT replace the earlier factory migrations, which
-- must already be applied. The app keeps working (without the split
-- feature) until this has been run.

ALTER TABLE `factory_prices`
  ADD COLUMN `good_leaf_price_per_kg` decimal(10,2) DEFAULT NULL AFTER `price_per_kg`;

ALTER TABLE `factory_deliveries`
  ADD COLUMN `good_leaf_weight` decimal(10,2) DEFAULT NULL AFTER `factory_weight`;
