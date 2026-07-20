# Current Database Schema

## booking_statuses

| Column | Type | Null | Key | Default | Extra | Comment |
|---|---|---|---|---|---|---|
| id | tinyint(3) unsigned | NO | PRI | NULL |  |  |
| name | varchar(32) | NO | UNI | NULL |  |  |

### Indexes

| Key name | Column | Seq | Unique | Index type | Comment |
|---|---|---|---|---|---|
| PRIMARY | id | 1 | Yes | BTREE |  |
| booking_statuses_name_unique | name | 1 | Yes | BTREE |  |

## bookings

| Column | Type | Null | Key | Default | Extra | Comment |
|---|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO | PRI | NULL | auto_increment |  |
| driver_id | bigint(20) unsigned | NO | MUL | NULL |  |  |
| parking_lot_id | bigint(20) unsigned | NO | MUL | NULL |  |  |
| space_index | smallint(5) unsigned | NO |  | 1 |  |  |
| start_time | datetime | NO |  | NULL |  |  |
| end_time | datetime | NO |  | NULL |  |  |
| status | tinyint(3) unsigned | NO |  | 10 |  |  |
| created_at | timestamp | YES |  | NULL |  |  |
| updated_at | timestamp | YES |  | NULL |  |  |

### Indexes

| Key name | Column | Seq | Unique | Index type | Comment |
|---|---|---|---|---|---|
| PRIMARY | id | 1 | Yes | BTREE |  |
| bookings_driver_id_status_index | driver_id | 1 | No | BTREE |  |
| bookings_driver_id_status_index | status | 2 | No | BTREE |  |
| bookings_slot_lookup_idx | parking_lot_id | 1 | No | BTREE |  |
| bookings_slot_lookup_idx | space_index | 2 | No | BTREE |  |
| bookings_slot_lookup_idx | start_time | 3 | No | BTREE |  |
| bookings_slot_lookup_idx | end_time | 4 | No | BTREE |  |

## cache

| Column | Type | Null | Key | Default | Extra | Comment |
|---|---|---|---|---|---|---|
| key | varchar(255) | NO | PRI | NULL |  |  |
| value | mediumtext | NO |  | NULL |  |  |
| expiration | bigint(20) | NO | MUL | NULL |  |  |

### Indexes

| Key name | Column | Seq | Unique | Index type | Comment |
|---|---|---|---|---|---|
| PRIMARY | key | 1 | Yes | BTREE |  |
| cache_expiration_index | expiration | 1 | No | BTREE |  |

## cache_locks

| Column | Type | Null | Key | Default | Extra | Comment |
|---|---|---|---|---|---|---|
| key | varchar(255) | NO | PRI | NULL |  |  |
| owner | varchar(255) | NO |  | NULL |  |  |
| expiration | bigint(20) | NO | MUL | NULL |  |  |

### Indexes

| Key name | Column | Seq | Unique | Index type | Comment |
|---|---|---|---|---|---|
| PRIMARY | key | 1 | Yes | BTREE |  |
| cache_locks_expiration_index | expiration | 1 | No | BTREE |  |

## failed_jobs

| Column | Type | Null | Key | Default | Extra | Comment |
|---|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO | PRI | NULL | auto_increment |  |
| uuid | varchar(255) | NO | UNI | NULL |  |  |
| connection | varchar(255) | NO | MUL | NULL |  |  |
| queue | varchar(255) | NO |  | NULL |  |  |
| payload | longtext | NO |  | NULL |  |  |
| exception | longtext | NO |  | NULL |  |  |
| failed_at | timestamp | NO |  | current_timestamp() |  |  |

### Indexes

| Key name | Column | Seq | Unique | Index type | Comment |
|---|---|---|---|---|---|
| PRIMARY | id | 1 | Yes | BTREE |  |
| failed_jobs_uuid_unique | uuid | 1 | Yes | BTREE |  |
| failed_jobs_connection_queue_failed_at_index | connection | 1 | No | BTREE |  |
| failed_jobs_connection_queue_failed_at_index | queue | 2 | No | BTREE |  |
| failed_jobs_connection_queue_failed_at_index | failed_at | 3 | No | BTREE |  |

## job_batches

| Column | Type | Null | Key | Default | Extra | Comment |
|---|---|---|---|---|---|---|
| id | varchar(255) | NO | PRI | NULL |  |  |
| name | varchar(255) | NO |  | NULL |  |  |
| total_jobs | int(11) | NO |  | NULL |  |  |
| pending_jobs | int(11) | NO |  | NULL |  |  |
| failed_jobs | int(11) | NO |  | NULL |  |  |
| failed_job_ids | longtext | NO |  | NULL |  |  |
| options | mediumtext | YES |  | NULL |  |  |
| cancelled_at | int(11) | YES |  | NULL |  |  |
| created_at | int(11) | NO |  | NULL |  |  |
| finished_at | int(11) | YES |  | NULL |  |  |

### Indexes

| Key name | Column | Seq | Unique | Index type | Comment |
|---|---|---|---|---|---|
| PRIMARY | id | 1 | Yes | BTREE |  |

## jobs

| Column | Type | Null | Key | Default | Extra | Comment |
|---|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO | PRI | NULL | auto_increment |  |
| queue | varchar(255) | NO | MUL | NULL |  |  |
| payload | longtext | NO |  | NULL |  |  |
| attempts | smallint(5) unsigned | NO |  | NULL |  |  |
| reserved_at | int(10) unsigned | YES |  | NULL |  |  |
| available_at | int(10) unsigned | NO |  | NULL |  |  |
| created_at | int(10) unsigned | NO |  | NULL |  |  |

### Indexes

| Key name | Column | Seq | Unique | Index type | Comment |
|---|---|---|---|---|---|
| PRIMARY | id | 1 | Yes | BTREE |  |
| jobs_queue_index | queue | 1 | No | BTREE |  |

## lot_verification_statuses

| Column | Type | Null | Key | Default | Extra | Comment |
|---|---|---|---|---|---|---|
| id | tinyint(3) unsigned | NO | PRI | NULL |  |  |
| name | varchar(32) | NO | UNI | NULL |  |  |

### Indexes

| Key name | Column | Seq | Unique | Index type | Comment |
|---|---|---|---|---|---|
| PRIMARY | id | 1 | Yes | BTREE |  |
| lot_verification_statuses_name_unique | name | 1 | Yes | BTREE |  |

## migrations

| Column | Type | Null | Key | Default | Extra | Comment |
|---|---|---|---|---|---|---|
| id | int(10) unsigned | NO | PRI | NULL | auto_increment |  |
| migration | varchar(255) | NO |  | NULL |  |  |
| batch | int(11) | NO |  | NULL |  |  |

### Indexes

| Key name | Column | Seq | Unique | Index type | Comment |
|---|---|---|---|---|---|
| PRIMARY | id | 1 | Yes | BTREE |  |

## parking_lot_hours

| Column | Type | Null | Key | Default | Extra | Comment |
|---|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO | PRI | NULL | auto_increment |  |
| parking_lot_id | bigint(20) unsigned | NO | MUL | NULL |  |  |
| date | date | NO | MUL | NULL |  |  |
| open_time | time | YES |  | NULL |  |  |
| close_time | time | YES |  | NULL |  |  |
| is_closed | tinyint(1) | NO |  | 0 |  |  |
| created_at | timestamp | YES |  | NULL |  |  |
| updated_at | timestamp | YES |  | NULL |  |  |

### Indexes

| Key name | Column | Seq | Unique | Index type | Comment |
|---|---|---|---|---|---|
| PRIMARY | id | 1 | Yes | BTREE |  |
| parking_lot_hours_parking_lot_id_date_unique | parking_lot_id | 1 | Yes | BTREE |  |
| parking_lot_hours_parking_lot_id_date_unique | date | 2 | Yes | BTREE |  |
| parking_lot_hours_date_index | date | 1 | No | BTREE |  |

## parking_lots

| Column | Type | Null | Key | Default | Extra | Comment |
|---|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO | PRI | NULL | auto_increment |  |
| owner_id | bigint(20) unsigned | NO | MUL | NULL |  |  |
| name | varchar(255) | NO |  | NULL |  |  |
| description | text | YES |  | NULL |  |  |
| latitude | decimal(10,7) | NO |  | NULL |  |  |
| longitude | decimal(10,7) | NO |  | NULL |  |  |
| hourly_rate | decimal(8,2) | NO |  | NULL |  |  |
| total_capacity | int(11) | NO |  | NULL |  |  |
| available_spots | int(11) | NO |  | NULL |  |  |
| default_space_size | varchar(255) | NO |  | standard |  |  |
| default_open_time | time | NO |  | NULL |  |  |
| default_close_time | time | NO |  | NULL |  |  |
| verification_status | varchar(16) | NO |  | pending |  |  |
| rejection_reason | text | YES |  | NULL |  |  |
| created_at | timestamp | YES |  | NULL |  |  |
| updated_at | timestamp | YES |  | NULL |  |  |

### Indexes

| Key name | Column | Seq | Unique | Index type | Comment |
|---|---|---|---|---|---|
| PRIMARY | id | 1 | Yes | BTREE |  |
| parking_lots_owner_id_foreign | owner_id | 1 | No | BTREE |  |

## parking_spaces

| Column | Type | Null | Key | Default | Extra | Comment |
|---|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO | PRI | NULL | auto_increment |  |
| parking_lot_id | bigint(20) unsigned | NO | MUL | NULL |  |  |
| space_index | smallint(5) unsigned | NO |  | NULL |  |  |
| size | varchar(255) | NO |  | standard |  |  |
| status | tinyint(3) unsigned | NO |  | 10 |  |  |
| created_at | timestamp | YES |  | NULL |  |  |
| updated_at | timestamp | YES |  | NULL |  |  |

### Indexes

| Key name | Column | Seq | Unique | Index type | Comment |
|---|---|---|---|---|---|
| PRIMARY | id | 1 | Yes | BTREE |  |
| parking_spaces_space_idx_uniq | parking_lot_id | 1 | Yes | BTREE |  |
| parking_spaces_space_idx_uniq | space_index | 2 | Yes | BTREE |  |
| parking_spaces_lot_status_idx | parking_lot_id | 1 | No | BTREE |  |
| parking_spaces_lot_status_idx | status | 2 | No | BTREE |  |

## password_reset_tokens

| Column | Type | Null | Key | Default | Extra | Comment |
|---|---|---|---|---|---|---|
| email | varchar(255) | NO | PRI | NULL |  |  |
| token | varchar(255) | NO |  | NULL |  |  |
| created_at | timestamp | YES |  | NULL |  |  |

### Indexes

| Key name | Column | Seq | Unique | Index type | Comment |
|---|---|---|---|---|---|
| PRIMARY | email | 1 | Yes | BTREE |  |

## reviews

| Column | Type | Null | Key | Default | Extra | Comment |
|---|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO | PRI | NULL | auto_increment |  |
| driver_id | bigint(20) unsigned | NO | MUL | NULL |  |  |
| parking_lot_id | bigint(20) unsigned | NO | MUL | NULL |  |  |
| rating | tinyint(3) unsigned | NO |  | NULL |  |  |
| comment | text | YES |  | NULL |  |  |
| created_at | timestamp | YES |  | NULL |  |  |
| updated_at | timestamp | YES |  | NULL |  |  |

### Indexes

| Key name | Column | Seq | Unique | Index type | Comment |
|---|---|---|---|---|---|
| PRIMARY | id | 1 | Yes | BTREE |  |
| reviews_driver_id_parking_lot_id_unique | driver_id | 1 | Yes | BTREE |  |
| reviews_driver_id_parking_lot_id_unique | parking_lot_id | 2 | Yes | BTREE |  |
| reviews_parking_lot_id_rating_index | parking_lot_id | 1 | No | BTREE |  |
| reviews_parking_lot_id_rating_index | rating | 2 | No | BTREE |  |

## sessions

| Column | Type | Null | Key | Default | Extra | Comment |
|---|---|---|---|---|---|---|
| id | varchar(255) | NO | PRI | NULL |  |  |
| user_id | bigint(20) unsigned | YES | MUL | NULL |  |  |
| ip_address | varchar(45) | YES |  | NULL |  |  |
| user_agent | text | YES |  | NULL |  |  |
| payload | text | NO |  | NULL |  |  |
| last_activity | int(11) | NO | MUL | NULL |  |  |

### Indexes

| Key name | Column | Seq | Unique | Index type | Comment |
|---|---|---|---|---|---|
| PRIMARY | id | 1 | Yes | BTREE |  |
| sessions_user_id_index | user_id | 1 | No | BTREE |  |
| sessions_last_activity_index | last_activity | 1 | No | BTREE |  |

## user_roles

| Column | Type | Null | Key | Default | Extra | Comment |
|---|---|---|---|---|---|---|
| id | tinyint(3) unsigned | NO | PRI | NULL |  |  |
| name | varchar(32) | NO | UNI | NULL |  |  |

### Indexes

| Key name | Column | Seq | Unique | Index type | Comment |
|---|---|---|---|---|---|
| PRIMARY | id | 1 | Yes | BTREE |  |
| user_roles_name_unique | name | 1 | Yes | BTREE |  |

## users

| Column | Type | Null | Key | Default | Extra | Comment |
|---|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO | PRI | NULL | auto_increment |  |
| name | varchar(255) | NO |  | NULL |  |  |
| email | varchar(255) | NO | UNI | NULL |  |  |
| email_verified_at | timestamp | YES |  | NULL |  |  |
| password | varchar(255) | NO |  | NULL |  |  |
| remember_token | varchar(100) | YES |  | NULL |  |  |
| created_at | timestamp | YES |  | NULL |  |  |
| updated_at | timestamp | YES |  | NULL |  |  |
| role | tinyint(3) unsigned | NO | MUL | 30 |  |  |
| phone | varchar(32) | YES |  | NULL |  |  |

### Indexes

| Key name | Column | Seq | Unique | Index type | Comment |
|---|---|---|---|---|---|
| PRIMARY | id | 1 | Yes | BTREE |  |
| users_email_unique | email | 1 | Yes | BTREE |  |
| users_role_index | role | 1 | No | BTREE |  |

