create table if not exists games (
	id int unsigned auto_increment primary key,
	player_1_name varchar(255) not null,
	player_1_seals tinyint unsigned not null default 0,
	player_2_name varchar(255) not null,
	player_2_seals tinyint unsigned not null default 0,
	status tinyint unsigned not null default 0,
	round_state longtext collate utf8mb4_bin not null,
	check (json_valid(`round_state`))
);
