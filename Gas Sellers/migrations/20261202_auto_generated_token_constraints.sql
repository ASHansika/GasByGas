ALTER TABLE outlet_details
    ADD UNIQUE KEY uq_outlet_details_outlet_id (outlet_id);

ALTER TABLE delivery_details
    DROP FOREIGN KEY delivery_details_ibfk_1;

ALTER TABLE delivery_details
    ADD CONSTRAINT fk_delivery_details_outlet
    FOREIGN KEY (outlet_id) REFERENCES outlet_details (outlet_id);

ALTER TABLE gas_token_details
    DROP INDEX outlet_id,
    ADD UNIQUE KEY uq_gas_token_details_token (token);
