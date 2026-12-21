create table if not exists games (
	id int unsigned auto_increment primary key,
    code varchar(4) unique,
    player_1_sid varchar(255) not null,
	player_1_name varchar(255) not null,
	player_1_seals tinyint unsigned not null default 0,
    player_2_sid varchar(255),
	player_2_name varchar(255),
	player_2_seals tinyint unsigned not null default 0,
    forfeit_player_id tinyint unsigned,
    config longtext collate utf8mb4_bin not null,
    round_starting_player_id tinyint unsigned default 1,
    round_number tinyint unsigned not null default 0,
	round_state longtext collate utf8mb4_bin,
    check (json_valid(`config`)),
	check (json_valid(`round_state`))
);
