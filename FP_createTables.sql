drop table if exists cart_item;
drop table if exists order_item;
drop table if exists product_history;
drop table if exists orders;
drop table if exists customer;
drop table if exists product_image;
drop table if exists stock;
drop table if exists product;
drop table if exists category;
drop table if exists employee;

create table employee(
	id int primary key,
	username varchar(32) not null unique,
	email varchar(255) not null unique,
	password_hash varchar(255) not null
);

create table category( 
	name varchar(32) primary key,
	description text not null
);

create table product( 
	id int primary key,
	name varchar(64) not null,
	description text,
	price decimal(8,2) not null check (price > 0),
	discontinued bool not null default FALSE,
	category_name varchar(32),
	foreign key (category_name)
		references category(name) 
		on update cascade
);

create table stock( 
	id int primary key,
	restock_threshold int not null check (restock_threshold >= 0) default 0,
	on_hand int not null check (on_hand >= 0) default 0,
	foreign key (id) 
	references product(id)
	on update cascade
);

create table product_image( 
	id int primary key,
	image mediumblob not null,
	foreign key (id)
	references product(id)
);

create table customer(
	id int auto_increment primary key,
	username varchar(32) not null unique,
	password_hash varchar(255) not null,
	first_name varchar(64) not null,
	last_name varchar(64) not null,
	email varchar(255) not null unique,
	ship_address text not null
);

create table orders(
	id int auto_increment primary key,
	ordered_at datetime not null default current_timestamp(),
	customer_id int not null,
	status enum('PROCESSING', 'SHIPPED', 'DELIVERED', 'CANCELLED') not null default 'PROCESSING',
	cost decimal(8,2) not null,
	foreign key (customer_id)
		references customer(id),
	constraint empty_orders 
		check (cost > 0),
	constraint one_customer 
		unique (id, customer_id)
);

create table product_history(
	id int auto_increment primary key,
	product_id int not null,
	action ENUM('INSERT', 'UPDATE', 'DELETE') not null,
	employee_id int,
	customer_id int,
	order_id int,
	changed_at datetime not null 
	default current_timestamp(),
	old_price decimal(8,2),
	new_price decimal(8,2) check (new_price > 0),
	old_stock int,
	new_stock int check (new_stock >= 0),
	foreign key (product_id)
		references product(id),
	foreign key (employee_id)
		references employee(id),
	foreign key (order_id, customer_id)
		references orders(id, customer_id),
	constraint one_actor
		check ((employee_id is null) <> (customer_id is null)),
	constraint customer_has_order
		check ((customer_id is not null and order_id is not null and action = 'UPDATE') 
		or (employee_id is not null and order_id is null))
);

create table order_item(
	product_id int,
	order_id int, 
	purchase_price decimal(8,2) not null check (purchase_price > 0),
	quantity int not null,
	primary key (product_id, order_id),
	foreign key (product_id)
		references product(id),
	foreign key (order_id)
		references orders(id)
);

create table cart_item(
	customer_id int,
	product_id int,
	quantity int not null,
	primary key (customer_id, product_id),
	foreign key (customer_id)
		references customer(id)
		on delete cascade,
	foreign key (product_id)
		references product(id)
);