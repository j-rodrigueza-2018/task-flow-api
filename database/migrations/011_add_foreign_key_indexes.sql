-- PostgreSQL does not index foreign keys, and the UNIQUE constraints of board_users and task_users do not help
-- to search only by user_id because it is their second column.
CREATE INDEX idx_board_users_user_id ON board_users (user_id);
CREATE INDEX idx_task_users_user_id ON task_users (user_id);
CREATE INDEX idx_tasks_board_id ON tasks (board_id);
