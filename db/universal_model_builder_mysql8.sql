-- ============================================================================
-- Universal Model Builder — базовая схема БД
-- Целевая СУБД: MySQL 8.0.16+ (InnoDB, utf8mb4)
-- Версия модели: 1.0 / MVP
--
-- ВАЖНО:
-- 1. Скрипт создаёт новую БД `universal_model_builder`, если её ещё нет.
--    При необходимости измените имя в CREATE DATABASE и USE.
-- 2. Скрипт НЕ удаляет существующие таблицы и данные.
-- 3. Время в DATETIME(6) приложение должно записывать в UTC.
-- 4. Правила доступа (например, принадлежность создателя области организации)
--    дополнительно проверяются в Symfony Security/Voters и сервисах.
-- 5. CHECK constraints реально проверяются начиная с MySQL 8.0.16.
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `universal_model_builder`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_0900_ai_ci;

USE `universal_model_builder`;

SET NAMES utf8mb4 COLLATE utf8mb4_0900_ai_ci;
SET time_zone = '+00:00';

-- ============================================================================
-- 1. USERS — учётные записи пользователей
-- ============================================================================
CREATE TABLE `users` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Первичный ключ пользователя',
    `email` VARCHAR(180) NOT NULL COMMENT 'Уникальный адрес электронной почты',
    `password_hash` VARCHAR(255) NOT NULL COMMENT 'Хеш пароля, созданный Symfony PasswordHasher',
    `full_name` VARCHAR(150) NOT NULL COMMENT 'Отображаемое имя пользователя',
    `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) COMMENT 'Дата и время регистрации (UTC)',

    PRIMARY KEY (`id`),
    CONSTRAINT `uq_users_email` UNIQUE (`email`)
) ENGINE = InnoDB
  DEFAULT CHARACTER SET = utf8mb4
  COLLATE = utf8mb4_0900_ai_ci
  COMMENT = 'Пользователи приложения';

-- ============================================================================
-- 2. ORGANIZATIONS — организации, которым принадлежат предметные области
-- ============================================================================
CREATE TABLE `organizations` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Первичный ключ организации',
    `created_by_user_id` BIGINT UNSIGNED NOT NULL COMMENT 'Пользователь, создавший организацию',
    `name` VARCHAR(150) NOT NULL COMMENT 'Название организации',
    `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) COMMENT 'Дата и время создания (UTC)',

    PRIMARY KEY (`id`),
    KEY `idx_organizations_creator` (`created_by_user_id`),

    CONSTRAINT `fk_organizations_creator`
        FOREIGN KEY (`created_by_user_id`) REFERENCES `users` (`id`)
        ON UPDATE RESTRICT ON DELETE RESTRICT
) ENGINE = InnoDB
  DEFAULT CHARACTER SET = utf8mb4
  COLLATE = utf8mb4_0900_ai_ci
  COMMENT = 'Организации — пространства совместной работы пользователей';

-- ============================================================================
-- 3. ORGANIZATION_MEMBERS — связь пользователей и организаций (M:N)
-- ============================================================================
CREATE TABLE `organization_members` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Первичный ключ записи участия',
    `organization_id` BIGINT UNSIGNED NOT NULL COMMENT 'Организация',
    `user_id` BIGINT UNSIGNED NOT NULL COMMENT 'Участник организации',
    `role` VARCHAR(20) NOT NULL DEFAULT 'MEMBER' COMMENT 'Роль: ADMIN или MEMBER',
    `joined_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) COMMENT 'Дата вступления (UTC)',

    PRIMARY KEY (`id`),
    CONSTRAINT `uq_org_members_org_user` UNIQUE (`organization_id`, `user_id`),
    KEY `idx_org_members_user` (`user_id`),

    CONSTRAINT `chk_org_members_role`
        CHECK (`role` IN ('ADMIN', 'MEMBER')),

    CONSTRAINT `fk_org_members_organization`
        FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`)
        ON UPDATE RESTRICT ON DELETE CASCADE,
    CONSTRAINT `fk_org_members_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON UPDATE RESTRICT ON DELETE CASCADE
) ENGINE = InnoDB
  DEFAULT CHARACTER SET = utf8mb4
  COLLATE = utf8mb4_0900_ai_ci
  COMMENT = 'Участники организаций и их роли';

-- ============================================================================
-- 4. DOMAINS — предметные области организации
-- ============================================================================
CREATE TABLE `domains` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Первичный ключ предметной области',
    `organization_id` BIGINT UNSIGNED NOT NULL COMMENT 'Организация-владелец области',
    `created_by_user_id` BIGINT UNSIGNED NOT NULL COMMENT 'Пользователь, создавший область',
    `name` VARCHAR(150) NOT NULL COMMENT 'Название предметной области',
    `description` TEXT NULL COMMENT 'Описание предметной области',
    `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) COMMENT 'Дата и время создания (UTC)',

    PRIMARY KEY (`id`),
    CONSTRAINT `uq_domains_org_name` UNIQUE (`organization_id`, `name`),
    KEY `idx_domains_creator` (`created_by_user_id`),

    CONSTRAINT `fk_domains_organization`
        FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT `fk_domains_creator`
        FOREIGN KEY (`created_by_user_id`) REFERENCES `users` (`id`)
        ON UPDATE RESTRICT ON DELETE RESTRICT
) ENGINE = InnoDB
  DEFAULT CHARACTER SET = utf8mb4
  COLLATE = utf8mb4_0900_ai_ci
  COMMENT = 'Предметные области, принадлежащие организациям';

-- ============================================================================
-- 5. ENTITY_DEFINITIONS — определения типов сущностей внутри области
-- ============================================================================
CREATE TABLE `entity_definitions` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Первичный ключ определения сущности',
    `domain_id` BIGINT UNSIGNED NOT NULL COMMENT 'Предметная область',
    `name` VARCHAR(150) NOT NULL COMMENT 'Название типа сущности, например Машина',
    `description` TEXT NULL COMMENT 'Описание типа сущности',
    `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) COMMENT 'Дата и время создания (UTC)',

    PRIMARY KEY (`id`),
    CONSTRAINT `uq_entity_defs_domain_name` UNIQUE (`domain_id`, `name`),
    -- Составной уникальный ключ нужен для проверки согласованности внешних связей.
    CONSTRAINT `uq_entity_defs_id_domain` UNIQUE (`id`, `domain_id`),

    CONSTRAINT `fk_entity_defs_domain`
        FOREIGN KEY (`domain_id`) REFERENCES `domains` (`id`)
        ON UPDATE RESTRICT ON DELETE RESTRICT
) ENGINE = InnoDB
  DEFAULT CHARACTER SET = utf8mb4
  COLLATE = utf8mb4_0900_ai_ci
  COMMENT = 'Определения сущностей, созданные внутри предметных областей';

-- ============================================================================
-- 6. ATTRIBUTE_DEFINITIONS — определения показателей сущности
-- ============================================================================
CREATE TABLE `attribute_definitions` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Первичный ключ определения показателя',
    `entity_definition_id` BIGINT UNSIGNED NOT NULL COMMENT 'Определение сущности, которой принадлежит показатель',
    `name` VARCHAR(150) NOT NULL COMMENT 'Название показателя, например Скорость',
    `code` VARCHAR(64) NOT NULL COMMENT 'Системный код для формул, например speed',
    `data_type` VARCHAR(20) NOT NULL DEFAULT 'NUMBER' COMMENT 'Тип данных; в MVP поддерживается NUMBER',
    `unit` VARCHAR(32) NULL COMMENT 'Единица измерения, например км/ч',
    `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) COMMENT 'Дата и время создания (UTC)',

    PRIMARY KEY (`id`),
    CONSTRAINT `uq_attr_defs_entity_name` UNIQUE (`entity_definition_id`, `name`),
    CONSTRAINT `uq_attr_defs_entity_code` UNIQUE (`entity_definition_id`, `code`),
    -- Составной ключ позволяет гарантировать принадлежность показателя сущности.
    CONSTRAINT `uq_attr_defs_id_entity` UNIQUE (`id`, `entity_definition_id`),

    CONSTRAINT `chk_attr_defs_data_type`
        CHECK (`data_type` IN ('NUMBER')),

    CONSTRAINT `fk_attr_defs_entity`
        FOREIGN KEY (`entity_definition_id`) REFERENCES `entity_definitions` (`id`)
        ON UPDATE RESTRICT ON DELETE RESTRICT
) ENGINE = InnoDB
  DEFAULT CHARACTER SET = utf8mb4
  COLLATE = utf8mb4_0900_ai_ci
  COMMENT = 'Описания показателей, доступных у каждого типа сущности';

-- ============================================================================
-- 7. ENTITY_INSTANCES — конкретные экземпляры сущностей
-- ============================================================================
CREATE TABLE `entity_instances` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Первичный ключ экземпляра сущности',
    `entity_definition_id` BIGINT UNSIGNED NOT NULL COMMENT 'Тип сущности, по которому создан экземпляр',
    `name` VARCHAR(150) NOT NULL COMMENT 'Название конкретного объекта, например Ferrari F1',
    `description` TEXT NULL COMMENT 'Описание конкретного объекта',
    `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) COMMENT 'Дата и время создания (UTC)',

    PRIMARY KEY (`id`),
    CONSTRAINT `uq_entity_instances_type_name` UNIQUE (`entity_definition_id`, `name`),
    -- Составной ключ используется внешними ключами таблиц measurements и calculation_runs.
    CONSTRAINT `uq_entity_instances_id_type` UNIQUE (`id`, `entity_definition_id`),

    CONSTRAINT `fk_entity_instances_definition`
        FOREIGN KEY (`entity_definition_id`) REFERENCES `entity_definitions` (`id`)
        ON UPDATE RESTRICT ON DELETE RESTRICT
) ENGINE = InnoDB
  DEFAULT CHARACTER SET = utf8mb4
  COLLATE = utf8mb4_0900_ai_ci
  COMMENT = 'Конкретные объекты, созданные на основе определений сущностей';

-- ============================================================================
-- 8. MEASUREMENTS — измеренные значения показателей с историей по времени
-- ============================================================================
CREATE TABLE `measurements` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Первичный ключ измерения',
    `entity_instance_id` BIGINT UNSIGNED NOT NULL COMMENT 'Экземпляр сущности, у которого выполнено измерение',
    `attribute_definition_id` BIGINT UNSIGNED NOT NULL COMMENT 'Измеряемый показатель',
    `entity_definition_id` BIGINT UNSIGNED NOT NULL COMMENT 'Техническое поле для проверки принадлежности экземпляра и показателя одному типу сущности',
    `created_by_user_id` BIGINT UNSIGNED NOT NULL COMMENT 'Пользователь, записавший измерение',
    `numeric_value` DECIMAL(20, 6) NOT NULL COMMENT 'Числовое значение измерения',
    `measured_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) COMMENT 'Момент фактического измерения (UTC)',
    `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) COMMENT 'Момент сохранения записи в БД (UTC)',

    PRIMARY KEY (`id`),
    KEY `idx_measurements_latest` (`entity_instance_id`, `attribute_definition_id`, `measured_at`, `id`),
    KEY `idx_measurements_instance_type` (`entity_instance_id`, `entity_definition_id`),
    KEY `idx_measurements_attribute_type` (`attribute_definition_id`, `entity_definition_id`),
    KEY `idx_measurements_creator` (`created_by_user_id`),

    -- Обе составные связи гарантируют, что измеряемый показатель принадлежит
    -- тому же определению сущности, что и выбранный экземпляр.
    CONSTRAINT `fk_measurements_instance_type`
        FOREIGN KEY (`entity_instance_id`, `entity_definition_id`)
        REFERENCES `entity_instances` (`id`, `entity_definition_id`)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT `fk_measurements_attribute_type`
        FOREIGN KEY (`attribute_definition_id`, `entity_definition_id`)
        REFERENCES `attribute_definitions` (`id`, `entity_definition_id`)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT `fk_measurements_creator`
        FOREIGN KEY (`created_by_user_id`) REFERENCES `users` (`id`)
        ON UPDATE RESTRICT ON DELETE RESTRICT
) ENGINE = InnoDB
  DEFAULT CHARACTER SET = utf8mb4
  COLLATE = utf8mb4_0900_ai_ci
  COMMENT = 'История числовых измерений показателей экземпляров сущностей';

-- ============================================================================
-- 9. FORMULAS — формулы, определённые для типа сущности
-- ============================================================================
CREATE TABLE `formulas` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Первичный ключ формулы',
    `entity_definition_id` BIGINT UNSIGNED NOT NULL COMMENT 'Тип сущности, для экземпляров которого предназначена формула',
    `created_by_user_id` BIGINT UNSIGNED NOT NULL COMMENT 'Пользователь, создавший формулу',
    `name` VARCHAR(150) NOT NULL COMMENT 'Название формулы',
    `expression` TEXT NOT NULL COMMENT 'Выражение, например speed * duration',
    `result_unit` VARCHAR(32) NULL COMMENT 'Единица измерения результата, например км',
    `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) COMMENT 'Дата и время создания (UTC)',

    PRIMARY KEY (`id`),
    CONSTRAINT `uq_formulas_type_name` UNIQUE (`entity_definition_id`, `name`),
    -- Составной ключ нужен для контроля формул в formula_inputs и calculation_runs.
    CONSTRAINT `uq_formulas_id_type` UNIQUE (`id`, `entity_definition_id`),
    KEY `idx_formulas_creator` (`created_by_user_id`),

    CONSTRAINT `fk_formulas_entity_definition`
        FOREIGN KEY (`entity_definition_id`) REFERENCES `entity_definitions` (`id`)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT `fk_formulas_creator`
        FOREIGN KEY (`created_by_user_id`) REFERENCES `users` (`id`)
        ON UPDATE RESTRICT ON DELETE RESTRICT
) ENGINE = InnoDB
  DEFAULT CHARACTER SET = utf8mb4
  COLLATE = utf8mb4_0900_ai_ci
  COMMENT = 'Пользовательские математические формулы для определений сущностей';

-- ============================================================================
-- 10. FORMULA_INPUTS — показатели, на которые ссылается формула
-- ============================================================================
CREATE TABLE `formula_inputs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Первичный ключ входного параметра формулы',
    `formula_id` BIGINT UNSIGNED NOT NULL COMMENT 'Формула',
    `attribute_definition_id` BIGINT UNSIGNED NOT NULL COMMENT 'Показатель, используемый формулой',
    `entity_definition_id` BIGINT UNSIGNED NOT NULL COMMENT 'Техническое поле для проверки принадлежности показателя формуле',
    `variable_name` VARCHAR(64) NOT NULL COMMENT 'Имя переменной в выражении, например speed',

    PRIMARY KEY (`id`),
    CONSTRAINT `uq_formula_inputs_variable` UNIQUE (`formula_id`, `variable_name`),
    CONSTRAINT `uq_formula_inputs_attribute` UNIQUE (`formula_id`, `attribute_definition_id`),
    KEY `idx_formula_inputs_formula_type` (`formula_id`, `entity_definition_id`),
    KEY `idx_formula_inputs_attribute_type` (`attribute_definition_id`, `entity_definition_id`),

    -- Формула и показатель должны относиться к одному определению сущности.
    CONSTRAINT `fk_formula_inputs_formula_type`
        FOREIGN KEY (`formula_id`, `entity_definition_id`)
        REFERENCES `formulas` (`id`, `entity_definition_id`)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT `fk_formula_inputs_attribute_type`
        FOREIGN KEY (`attribute_definition_id`, `entity_definition_id`)
        REFERENCES `attribute_definitions` (`id`, `entity_definition_id`)
        ON UPDATE RESTRICT ON DELETE RESTRICT
) ENGINE = InnoDB
  DEFAULT CHARACTER SET = utf8mb4
  COLLATE = utf8mb4_0900_ai_ci
  COMMENT = 'Связь формул с используемыми показателями и именами переменных';

-- ============================================================================
-- 11. CALCULATION_RUNS — история выполненных вычислений
-- ============================================================================
CREATE TABLE `calculation_runs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Первичный ключ запуска вычисления',
    `formula_id` BIGINT UNSIGNED NOT NULL COMMENT 'Выполненная формула',
    `entity_instance_id` BIGINT UNSIGNED NOT NULL COMMENT 'Экземпляр сущности, для которого выполнялся расчёт',
    `entity_definition_id` BIGINT UNSIGNED NOT NULL COMMENT 'Техническое поле для проверки соответствия формулы и экземпляра',
    `executed_by_user_id` BIGINT UNSIGNED NOT NULL COMMENT 'Пользователь, запустивший вычисление',
    `expression_snapshot` TEXT NOT NULL COMMENT 'Копия выражения на момент вычисления',
    `inputs_snapshot` JSON NOT NULL COMMENT 'JSON со значениями переменных и ID использованных измерений',
    `result_value` DECIMAL(30, 10) NULL COMMENT 'Числовой результат успешного вычисления',
    `status` VARCHAR(20) NOT NULL COMMENT 'Статус: SUCCESS или ERROR',
    `error_message` TEXT NULL COMMENT 'Описание ошибки, если вычисление завершилось неуспешно',
    `calculated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) COMMENT 'Дата и время вычисления (UTC)',

    PRIMARY KEY (`id`),
    KEY `idx_calculation_runs_instance_date` (`entity_instance_id`, `calculated_at`),
    KEY `idx_calculation_runs_formula_date` (`formula_id`, `calculated_at`),
    KEY `idx_calculation_runs_executor` (`executed_by_user_id`),
    KEY `idx_calculation_runs_formula_type` (`formula_id`, `entity_definition_id`),
    KEY `idx_calculation_runs_instance_type` (`entity_instance_id`, `entity_definition_id`),

    CONSTRAINT `chk_calculation_runs_status`
        CHECK (
            (`status` = 'SUCCESS' AND `result_value` IS NOT NULL AND `error_message` IS NULL)
            OR
            (`status` = 'ERROR' AND `result_value` IS NULL AND `error_message` IS NOT NULL)
        ),

    -- Запрещает запускать формулу для экземпляра другого типа сущности.
    CONSTRAINT `fk_calculation_runs_formula_type`
        FOREIGN KEY (`formula_id`, `entity_definition_id`)
        REFERENCES `formulas` (`id`, `entity_definition_id`)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT `fk_calculation_runs_instance_type`
        FOREIGN KEY (`entity_instance_id`, `entity_definition_id`)
        REFERENCES `entity_instances` (`id`, `entity_definition_id`)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT `fk_calculation_runs_executor`
        FOREIGN KEY (`executed_by_user_id`) REFERENCES `users` (`id`)
        ON UPDATE RESTRICT ON DELETE RESTRICT
) ENGINE = InnoDB
  DEFAULT CHARACTER SET = utf8mb4
  COLLATE = utf8mb4_0900_ai_ci
  COMMENT = 'История вычислений, включая снимки формулы и использованных входных значений';

-- ============================================================================
-- Конец схемы. Ожидается создание ровно 11 основных таблиц.
-- ============================================================================
