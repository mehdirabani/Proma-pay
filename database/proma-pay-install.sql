
/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
DROP TABLE IF EXISTS `ai_action_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ai_action_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `instruction` text NOT NULL,
  `response_json` longtext DEFAULT NULL,
  `status` varchar(40) NOT NULL DEFAULT 'previewed',
  `applied_summary` text DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `confirmed_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_ai_action_user` (`user_id`),
  KEY `idx_ai_action_status` (`status`),
  CONSTRAINT `fk_ai_action_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- Financial Reconciliation Center: operational findings and workflow only.
-- These tables intentionally do not rewrite or cascade-delete financial source rows.
CREATE TABLE IF NOT EXISTS `financial_reconciliation_runs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `run_uuid` char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `run_type` varchar(20) NOT NULL,
  `scope_contract_id` bigint unsigned DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'running',
  `rule_version` varchar(40) NOT NULL,
  `coverage_basis` varchar(120) NOT NULL,
  `as_of_date` date NOT NULL,
  `last_contract_id` bigint unsigned NOT NULL DEFAULT 0,
  `max_contract_id` bigint unsigned NOT NULL DEFAULT 0,
  `target_count` int unsigned NOT NULL DEFAULT 0,
  `checked_count` int unsigned NOT NULL DEFAULT 0,
  `error_count` int unsigned NOT NULL DEFAULT 0,
  `discrepancy_count` int unsigned NOT NULL DEFAULT 0,
  `historical_gap_count` int unsigned NOT NULL DEFAULT 0,
  `started_by` bigint unsigned DEFAULT NULL,
  `error_summary` text DEFAULT NULL,
  `started_at` datetime NOT NULL,
  `heartbeat_at` datetime NOT NULL,
  `completed_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_fin_recon_run_uuid` (`run_uuid`),
  KEY `idx_fin_recon_run_status` (`status`,`heartbeat_at`,`id`),
  KEY `idx_fin_recon_run_scope` (`scope_contract_id`,`started_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `financial_reconciliation_discrepancies` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `stable_key` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `rule_id` varchar(20) NOT NULL,
  `rule_version` varchar(40) NOT NULL,
  `issue_type` varchar(80) NOT NULL,
  `classification` varchar(32) NOT NULL,
  `severity` varchar(20) NOT NULL,
  `status` varchar(32) NOT NULL DEFAULT 'open',
  `contract_id` bigint unsigned DEFAULT NULL,
  `customer_id` bigint unsigned DEFAULT NULL,
  `payment_id` bigint unsigned DEFAULT NULL,
  `payment_group_id` bigint unsigned DEFAULT NULL,
  `allocation_id` bigint unsigned DEFAULT NULL,
  `installment_id` bigint unsigned DEFAULT NULL,
  `ledger_event_id` bigint unsigned DEFAULT NULL,
  `expected_toman` bigint DEFAULT NULL,
  `actual_toman` bigint DEFAULT NULL,
  `difference_toman` bigint DEFAULT NULL,
  `source_fingerprint` char(64) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
  `evidence_json` longtext NOT NULL,
  `evidence_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `first_seen_run_id` bigint unsigned NOT NULL,
  `last_seen_run_id` bigint unsigned NOT NULL,
  `assigned_user_id` bigint unsigned DEFAULT NULL,
  `first_seen_at` datetime NOT NULL,
  `last_seen_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_fin_recon_discrepancy_stable` (`stable_key`),
  KEY `idx_fin_recon_discrepancy_queue` (`status`,`severity`,`last_seen_at`,`id`),
  KEY `idx_fin_recon_discrepancy_rule` (`rule_id`,`classification`,`status`,`id`),
  KEY `idx_fin_recon_discrepancy_contract` (`contract_id`,`status`,`id`),
  KEY `idx_fin_recon_discrepancy_payment` (`payment_id`,`id`),
  KEY `idx_fin_recon_discrepancy_group` (`payment_group_id`,`id`),
  KEY `idx_fin_recon_discrepancy_ledger` (`ledger_event_id`,`id`),
  KEY `idx_fin_recon_discrepancy_assignment` (`assigned_user_id`,`status`,`id`),
  KEY `idx_fin_recon_discrepancy_last_run` (`last_seen_run_id`,`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `financial_reconciliation_history` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `discrepancy_id` bigint unsigned DEFAULT NULL,
  `run_id` bigint unsigned DEFAULT NULL,
  `proposal_id` bigint unsigned DEFAULT NULL,
  `actor_id` bigint unsigned DEFAULT NULL,
  `actor_role` varchar(40) NOT NULL,
  `action` varchar(50) NOT NULL,
  `status_before` varchar(32) DEFAULT NULL,
  `status_after` varchar(32) DEFAULT NULL,
  `reason` text DEFAULT NULL,
  `evidence_json` longtext DEFAULT NULL,
  `idempotency_key` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `occurred_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_fin_recon_history_idempotency` (`idempotency_key`),
  KEY `idx_fin_recon_history_case` (`discrepancy_id`,`id`),
  KEY `idx_fin_recon_history_run` (`run_id`,`id`),
  KEY `idx_fin_recon_history_actor` (`actor_id`,`occurred_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `financial_reconciliation_proposals` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `proposal_uuid` char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `discrepancy_id` bigint unsigned NOT NULL,
  `correction_type` varchar(40) NOT NULL,
  `status` varchar(24) NOT NULL DEFAULT 'pending_approval',
  `source_fingerprint` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `preview_json` longtext NOT NULL,
  `reason` text NOT NULL,
  `proposed_by` bigint unsigned NOT NULL,
  `decided_by` bigint unsigned DEFAULT NULL,
  `decision_reason` text DEFAULT NULL,
  `apply_idempotency_key` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `operation_id` varchar(80) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
  `result_json` longtext DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `decided_at` datetime DEFAULT NULL,
  `applied_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_fin_recon_proposal_uuid` (`proposal_uuid`),
  UNIQUE KEY `uq_fin_recon_proposal_apply` (`apply_idempotency_key`),
  KEY `idx_fin_recon_proposal_queue` (`status`,`created_at`,`id`),
  KEY `idx_fin_recon_proposal_case` (`discrepancy_id`,`status`,`id`),
  KEY `idx_fin_recon_proposal_actor` (`proposed_by`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `audit_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `audit_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `audit_number` varchar(50) NOT NULL,
  `event_type` varchar(100) NOT NULL,
  `event_action` varchar(100) NOT NULL,
  `event_result` varchar(50) NOT NULL DEFAULT 'success',
  `severity` varchar(50) NOT NULL DEFAULT 'medium',
  `actor_type` varchar(50) NOT NULL DEFAULT 'user',
  `actor_user_id` bigint(20) unsigned DEFAULT NULL,
  `related_type` varchar(100) NOT NULL,
  `related_id` bigint(20) unsigned NOT NULL,
  `customer_id` bigint(20) unsigned DEFAULT NULL,
  `contract_id` bigint(20) unsigned DEFAULT NULL,
  `installment_id` bigint(20) unsigned DEFAULT NULL,
  `old_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`old_values`)),
  `new_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`new_values`)),
  `description` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `request_method` varchar(20) DEFAULT NULL,
  `request_path` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_audit_logs_audit_number` (`audit_number`),
  KEY `idx_audit_logs_event_type` (`event_type`),
  KEY `idx_audit_logs_event_action` (`event_action`),
  KEY `idx_audit_logs_related` (`related_type`,`related_id`),
  KEY `idx_audit_logs_contract_id` (`contract_id`),
  KEY `idx_audit_logs_created_at` (`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `chat_attachments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `chat_attachments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `message_id` bigint(20) unsigned NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `file_type` varchar(40) NOT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'pending',
  `reviewed_by` bigint(20) unsigned DEFAULT NULL,
  `review_note` text DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_chat_attachments_message` (`message_id`),
  KEY `idx_chat_attachments_status` (`status`),
  KEY `fk_chat_attachment_reviewer` (`reviewed_by`),
  CONSTRAINT `fk_chat_attachment_message` FOREIGN KEY (`message_id`) REFERENCES `messages` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_chat_attachment_reviewer` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `chat_channels`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `chat_channels` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(190) NOT NULL,
  `slug` varchar(100) NOT NULL,
  `type` varchar(40) NOT NULL DEFAULT 'public',
  `is_pinned` tinyint(1) NOT NULL DEFAULT 0,
  `is_system` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_chat_channels_slug` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `chat_channel_reads`;
CREATE TABLE `chat_channel_reads` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `channel_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `last_read_message_id` bigint(20) unsigned NOT NULL DEFAULT 0,
  `read_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_chat_channel_read_user` (`channel_id`,`user_id`),
  KEY `idx_chat_channel_reads_user` (`user_id`,`last_read_message_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
DROP TABLE IF EXISTS `contract_change_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `contract_change_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `contract_id` bigint(20) unsigned NOT NULL,
  `changed_by` bigint(20) unsigned DEFAULT NULL,
  `change_type` varchar(80) NOT NULL,
  `old_value_json` longtext DEFAULT NULL,
  `new_value_json` longtext DEFAULT NULL,
  `reason` text DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_contract_change_logs_contract` (`contract_id`),
  CONSTRAINT `fk_contract_change_logs_contract` FOREIGN KEY (`contract_id`) REFERENCES `contracts` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `contract_guarantees`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `contract_guarantees` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `contract_id` bigint(20) unsigned NOT NULL,
  `guarantee_type` varchar(50) NOT NULL,
  `guarantee_count` int(11) NOT NULL DEFAULT 1,
  `guarantee_amount` decimal(18,2) NOT NULL DEFAULT 0,
  `guarantee_serial` varchar(190) DEFAULT NULL,
  `guarantee_description` text DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_contract_guarantees_contract` (`contract_id`),
  CONSTRAINT `fk_contract_guarantees_contract` FOREIGN KEY (`contract_id`) REFERENCES `contracts` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `contract_guarantor_people`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `contract_guarantor_people` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `contract_id` bigint(20) unsigned NOT NULL,
  `full_name` varchar(190) NOT NULL,
  `father_name` varchar(190) DEFAULT NULL,
  `national_id` varchar(20) DEFAULT NULL,
  `mobile` varchar(30) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `relationship` varchar(100) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_contract_guarantor_people_contract` (`contract_id`),
  CONSTRAINT `fk_contract_guarantor_people_contract` FOREIGN KEY (`contract_id`) REFERENCES `contracts` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `contract_guarantors`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `contract_guarantors` (
  `contract_id` bigint(20) unsigned NOT NULL,
  `guarantor_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`contract_id`,`guarantor_id`),
  KEY `fk_guarantor_user` (`guarantor_id`),
  CONSTRAINT `fk_guarantor_contract` FOREIGN KEY (`contract_id`) REFERENCES `contracts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_guarantor_user` FOREIGN KEY (`guarantor_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `contract_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `contract_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `contract_id` bigint(20) unsigned NOT NULL,
  `product_model` varchar(190) NOT NULL,
  `imei_1` varchar(80) DEFAULT NULL,
  `imei_2` varchar(80) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_contract_items_contract` (`contract_id`),
  CONSTRAINT `fk_contract_items_contract` FOREIGN KEY (`contract_id`) REFERENCES `contracts` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `contracts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `contracts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `customer_id` bigint(20) unsigned NOT NULL,
  `contract_number` varchar(80) NOT NULL,
  `prefix` varchar(30) NOT NULL,
  `serial` bigint(20) unsigned NOT NULL,
  `principal_amount` decimal(18,2) NOT NULL,
  `down_payment_amount` bigint(20) unsigned NOT NULL DEFAULT 0,
  `monthly_interest_rate` decimal(8,4) NOT NULL DEFAULT 0.0000,
  `interest_type` varchar(30) NOT NULL,
  `months` int(11) NOT NULL,
  `start_date` date NOT NULL,
  `first_due_date` date NOT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'active',
  `cancelled_at` datetime DEFAULT NULL,
  `cancelled_by` bigint(20) unsigned DEFAULT NULL,
  `cancellation_reason` text DEFAULT NULL,
  `previous_status` varchar(30) DEFAULT NULL,
  `cancellation_metadata_json` longtext DEFAULT NULL,
  `assigned_operator_id` bigint(20) unsigned DEFAULT NULL,
  `seller_user_id` bigint(20) unsigned DEFAULT NULL,
  `marketer_user_id` bigint(20) unsigned DEFAULT NULL,
  `legal_status` varchar(30) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_contract_number` (`contract_number`),
  UNIQUE KEY `uq_prefix_serial` (`prefix`,`serial`),
  KEY `idx_contract_customer` (`customer_id`),
  KEY `idx_contract_operator` (`assigned_operator_id`),
  KEY `idx_contract_seller` (`seller_user_id`),
  KEY `idx_contract_marketer` (`marketer_user_id`),
  CONSTRAINT `fk_contract_customer` FOREIGN KEY (`customer_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_contract_operator` FOREIGN KEY (`assigned_operator_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `customer_merge_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `customer_merge_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `keep_customer_id` bigint(20) unsigned NOT NULL,
  `merged_customer_id` bigint(20) unsigned NOT NULL,
  `merged_by` bigint(20) unsigned DEFAULT NULL,
  `snapshot_json` longtext DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_customer_merge_keep` (`keep_customer_id`),
  KEY `idx_customer_merge_merged` (`merged_customer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `events`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `events` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `assigned_user_id` bigint(20) unsigned DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `title` varchar(190) NOT NULL,
  `event_date` date NOT NULL,
  `event_time` time DEFAULT NULL,
  `event_type` varchar(40) NOT NULL DEFAULT 'general',
  `priority` varchar(20) NOT NULL DEFAULT 'normal',
  `status` varchar(20) NOT NULL DEFAULT 'scheduled',
  `description` text DEFAULT NULL,
  `color` varchar(20) NOT NULL DEFAULT 'primary',
  `reminder_type` varchar(40) DEFAULT NULL,
  `reminder_at` datetime DEFAULT NULL,
  `reminder_sent_at` datetime DEFAULT NULL,
  `due_day_sent_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_events_date` (`event_date`),
  KEY `idx_events_assigned` (`assigned_user_id`),
  KEY `idx_events_reminder` (`reminder_at`,`reminder_sent_at`),
  KEY `fk_event_user` (`user_id`),
  CONSTRAINT `fk_event_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `generated_contract_documents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `generated_contract_documents` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `contract_id` bigint(20) unsigned NOT NULL,
  `template_version_id` bigint(20) unsigned DEFAULT NULL,
  `template_status` varchar(30) NOT NULL DEFAULT 'legacy',
  `rendered_title` varchar(190) DEFAULT NULL,
  `rendered_header` text DEFAULT NULL,
  `rendered_body` longtext NOT NULL,
  `generated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_generated_contract` (`contract_id`),
  CONSTRAINT `fk_generated_contract_documents_contract` FOREIGN KEY (`contract_id`) REFERENCES `contracts` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `identity_documents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `identity_documents` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `document_type` varchar(40) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'pending',
  `reviewed_by` bigint(20) unsigned DEFAULT NULL,
  `review_note` text DEFAULT NULL,
  `uploaded_at` datetime NOT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_identity_documents_user` (`user_id`),
  KEY `idx_identity_documents_status` (`status`),
  KEY `fk_identity_documents_reviewer` (`reviewed_by`),
  CONSTRAINT `fk_identity_documents_reviewer` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_identity_documents_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `file_audit_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `file_audit_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `file_id` bigint(20) unsigned NOT NULL,
  `action` varchar(80) NOT NULL,
  `actor_user_id` bigint(20) unsigned DEFAULT NULL,
  `details_json` longtext DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_file_audit_file` (`file_id`,`created_at`),
  KEY `idx_file_audit_actor` (`actor_user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `file_relations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `file_relations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `file_id` bigint(20) unsigned NOT NULL,
  `entity_type` varchar(60) NOT NULL,
  `entity_id` bigint(20) unsigned NOT NULL,
  `relation_type` varchar(60) NOT NULL DEFAULT 'attachment',
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_file_relation` (`file_id`,`entity_type`,`entity_id`,`relation_type`),
  KEY `idx_file_relations_entity` (`entity_type`,`entity_id`),
  KEY `idx_file_relations_file` (`file_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `files`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `files` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `file_uuid` char(32) NOT NULL,
  `original_name` varchar(255) NOT NULL,
  `stored_name` varchar(255) NOT NULL,
  `display_name` varchar(190) NOT NULL,
  `extension` varchar(20) NOT NULL,
  `mime_type` varchar(190) NOT NULL,
  `size_bytes` bigint(20) unsigned NOT NULL DEFAULT 0,
  `storage_disk` varchar(30) NOT NULL DEFAULT 'private',
  `storage_path` varchar(500) NOT NULL,
  `checksum_sha256` char(64) DEFAULT NULL,
  `category` varchar(50) NOT NULL DEFAULT 'general',
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `visibility` varchar(20) NOT NULL DEFAULT 'private',
  `uploader_user_id` bigint(20) unsigned DEFAULT NULL,
  `uploader_role` varchar(40) DEFAULT NULL,
  `related_entity_type` varchar(60) DEFAULT NULL,
  `related_entity_id` bigint(20) unsigned DEFAULT NULL,
  `parent_file_id` bigint(20) unsigned DEFAULT NULL,
  `version_number` int(10) unsigned NOT NULL DEFAULT 1,
  `description` text DEFAULT NULL,
  `tags_json` longtext DEFAULT NULL,
  `metadata_json` longtext DEFAULT NULL,
  `archived_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_by` bigint(20) unsigned DEFAULT NULL,
  `deletion_reason` text DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_files_uuid` (`file_uuid`),
  UNIQUE KEY `uq_files_storage_path` (`storage_path`),
  KEY `idx_files_status_created` (`status`,`created_at`),
  KEY `idx_files_category` (`category`),
  KEY `idx_files_uploader` (`uploader_user_id`),
  KEY `idx_files_related` (`related_entity_type`,`related_entity_id`),
  KEY `idx_files_parent` (`parent_file_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `import_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `import_batches` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `filename` varchar(255) NOT NULL,
  `status` varchar(40) NOT NULL,
  `raw_path` varchar(255) DEFAULT NULL,
  `parsed_json` longtext DEFAULT NULL,
  `error_summary` text DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_import_batch_user` (`user_id`),
  CONSTRAINT `fk_import_batch_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `import_rows`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `import_rows` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `batch_id` bigint(20) unsigned NOT NULL,
  `row_index` int(11) NOT NULL,
  `raw_json` longtext NOT NULL,
  `parsed_json` longtext DEFAULT NULL,
  `status` varchar(40) NOT NULL,
  `errors` text DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_import_row_batch` (`batch_id`),
  CONSTRAINT `fk_import_row_batch` FOREIGN KEY (`batch_id`) REFERENCES `import_batches` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `installments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `installments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `contract_id` bigint(20) unsigned NOT NULL,
  `installment_number` int(11) NOT NULL,
  `due_date` date NOT NULL,
  `base_amount` decimal(18,2) NOT NULL,
  `paid_amount` decimal(18,2) NOT NULL DEFAULT 0.00,
  `remaining_amount` decimal(18,2) NOT NULL DEFAULT 0.00,
  `last_payment_date` date DEFAULT NULL,
  `effective_settlement_at` datetime DEFAULT NULL,
  `manual_penalty_adjustment` decimal(18,2) NOT NULL DEFAULT 0.00,
  `manual_reward_adjustment` decimal(18,2) NOT NULL DEFAULT 0.00,
  `penalty_discount_amount` decimal(18,2) NOT NULL DEFAULT 0.00,
  `status` varchar(30) NOT NULL DEFAULT 'pending',
  `cancelled_at` datetime DEFAULT NULL,
  `cancelled_by` bigint(20) unsigned DEFAULT NULL,
  `cancellation_reason` text DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `guarantee_serial` varchar(190) DEFAULT NULL,
  `is_custom` tinyint(1) NOT NULL DEFAULT 0,
  `early_reward_enabled` tinyint(1) DEFAULT NULL,
  `custom_title` varchar(190) DEFAULT NULL,
  `custom_description` text DEFAULT NULL,
  `internal_note` text DEFAULT NULL,
  `customer_visible` tinyint(1) NOT NULL DEFAULT 1,
  `created_reason` varchar(100) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_contract_installment` (`contract_id`,`installment_number`),
  KEY `idx_due_status` (`due_date`,`status`),
    KEY `idx_installments_due_status_contract` (`due_date`,`status`,`contract_id`),
  CONSTRAINT `fk_installment_contract` FOREIGN KEY (`contract_id`) REFERENCES `contracts` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `legal_case_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `legal_case_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `contract_id` bigint(20) unsigned NOT NULL,
  `legal_case_id` bigint(20) unsigned DEFAULT NULL,
  `action_stage` varchar(80) NOT NULL,
  `action_title` varchar(190) NOT NULL,
  `description` text DEFAULT NULL,
  `action_date` date NOT NULL,
  `action_time` time DEFAULT NULL,
  `registered_by` bigint(20) unsigned DEFAULT NULL,
  `assigned_lawyer_id` bigint(20) unsigned DEFAULT NULL,
  `next_status` varchar(80) DEFAULT NULL,
  `attachment_path` varchar(255) DEFAULT NULL,
  `cost_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `cost_type` varchar(80) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_legal_case_logs_contract` (`contract_id`),
  KEY `idx_legal_case_logs_case` (`legal_case_id`),
  KEY `idx_legal_case_logs_stage` (`action_stage`),
  KEY `idx_legal_case_logs_date` (`action_date`),
  KEY `fk_legal_case_logs_registered_by` (`registered_by`),
  KEY `fk_legal_case_logs_lawyer` (`assigned_lawyer_id`),
  CONSTRAINT `fk_legal_case_logs_case` FOREIGN KEY (`legal_case_id`) REFERENCES `legal_cases` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_legal_case_logs_contract` FOREIGN KEY (`contract_id`) REFERENCES `contracts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_legal_case_logs_lawyer` FOREIGN KEY (`assigned_lawyer_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_legal_case_logs_registered_by` FOREIGN KEY (`registered_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `legal_cases`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `legal_cases` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `lawyer_id` bigint(20) unsigned DEFAULT NULL,
  `customer_id` bigint(20) unsigned NOT NULL,
  `contract_id` bigint(20) unsigned NOT NULL,
  `status` varchar(30) NOT NULL,
  `stage` varchar(190) NOT NULL,
  `complaint_number` varchar(100) DEFAULT NULL,
  `notice_date` date DEFAULT NULL,
  `court_date` date DEFAULT NULL,
  `hearing_date` date DEFAULT NULL,
  `expense_amount` decimal(18,2) NOT NULL DEFAULT 0.00,
  `expense_reason` text DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `request_uuid` varchar(64) DEFAULT NULL,
  `legal_referred_at` datetime DEFAULT NULL,
  `archived_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_legal_lawyer` (`lawyer_id`),
  KEY `fk_legal_customer` (`customer_id`),
  KEY `fk_legal_contract` (`contract_id`),
    KEY `idx_legal_customer_updated_id` (`customer_id`,`updated_at`,`id`),
  KEY `idx_legal_contract_status` (`contract_id`,`status`),
  UNIQUE KEY `uq_legal_case_request_uuid` (`request_uuid`),
  CONSTRAINT `fk_legal_contract` FOREIGN KEY (`contract_id`) REFERENCES `contracts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_legal_customer` FOREIGN KEY (`customer_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_legal_lawyer` FOREIGN KEY (`lawyer_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `medals`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `medals` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `title` varchar(190) NOT NULL,
  `description` text DEFAULT NULL,
  `points` int(11) NOT NULL DEFAULT 0,
  `code` varchar(80) DEFAULT NULL,
  `icon_key` varchar(40) DEFAULT 'award',
  `source` varchar(40) NOT NULL DEFAULT 'manual',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `updated_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_medals_user_code` (`user_id`,`code`),
  CONSTRAINT `fk_medal_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `messages` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `sender_id` bigint(20) unsigned NOT NULL,
  `receiver_id` bigint(20) unsigned DEFAULT NULL,
  `channel_id` bigint(20) unsigned DEFAULT NULL,
  `body` text NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `target_unit` varchar(80) DEFAULT NULL,
  `is_system` tinyint(1) NOT NULL DEFAULT 0,
  `read_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_message_pair` (`sender_id`,`receiver_id`,`id`),
  KEY `idx_message_reverse_pair` (`receiver_id`,`sender_id`,`id`),
  KEY `idx_message_unread` (`receiver_id`,`is_read`),
  KEY `idx_message_channel` (`channel_id`,`id`),
  CONSTRAINT `fk_message_channel` FOREIGN KEY (`channel_id`) REFERENCES `chat_channels` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_message_receiver` FOREIGN KEY (`receiver_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_message_sender` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `notifications` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `title` varchar(190) NOT NULL,
  `body` text NOT NULL,
  `type` varchar(40) NOT NULL,
  `url` varchar(255) DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `delivered_at` datetime DEFAULT NULL,
  `seen_at` datetime DEFAULT NULL,
  `read_at` datetime DEFAULT NULL,
  `archived_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `actioned_at` datetime DEFAULT NULL,
  `dedupe_key` varchar(190) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_notification_recipient_dedupe` (`user_id`,`dedupe_key`),
  KEY `idx_notification_user` (`user_id`,`is_read`),
  KEY `idx_notification_active_user` (`user_id`,`deleted_at`,`archived_at`,`id`),
  CONSTRAINT `fk_notification_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `operator_calls`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `operator_calls` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `operator_id` bigint(20) unsigned NOT NULL,
  `customer_id` bigint(20) unsigned NOT NULL,
  `contract_id` bigint(20) unsigned NOT NULL,
  `installment_id` bigint(20) unsigned DEFAULT NULL,
  `call_result` varchar(190) NOT NULL,
  `notes` text DEFAULT NULL,
  `next_followup_date` date DEFAULT NULL,
  `promise_payment_date` date DEFAULT NULL,
  `action_type` varchar(40) DEFAULT NULL,
  `contact_target` varchar(32) DEFAULT NULL,
  `result_code` varchar(40) DEFAULT NULL,
  `promise_amount_toman` bigint(20) unsigned DEFAULT NULL,
  `promise_event_type` varchar(20) DEFAULT NULL,
  `related_promise_call_id` bigint(20) unsigned DEFAULT NULL,
  `next_action_type` varchar(40) DEFAULT NULL,
  `baseline_overdue_amount_toman` bigint(20) unsigned DEFAULT NULL,
  `baseline_snapshot_status` varchar(24) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_operator_calls_operator` (`operator_id`),
  KEY `idx_operator_calls_contract_created` (`contract_id`,`created_at`,`id`),
  KEY `idx_operator_calls_promise` (`contract_id`,`promise_payment_date`,`id`),
  KEY `fk_call_customer` (`customer_id`),
  KEY `fk_call_contract` (`contract_id`),
  KEY `fk_call_installment` (`installment_id`),
  CONSTRAINT `fk_call_contract` FOREIGN KEY (`contract_id`) REFERENCES `contracts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_call_customer` FOREIGN KEY (`customer_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_call_installment` FOREIGN KEY (`installment_id`) REFERENCES `installments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_call_operator` FOREIGN KEY (`operator_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `password_resets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `password_resets` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `mobile` varchar(30) NOT NULL,
  `code_hash` varchar(255) NOT NULL,
  `attempts` int(11) NOT NULL DEFAULT 0,
  `expires_at` datetime NOT NULL,
  `used_at` datetime DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_password_resets_user` (`user_id`,`used_at`,`expires_at`),
  KEY `idx_password_resets_expiry` (`expires_at`,`used_at`),
  CONSTRAINT `fk_password_resets_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `payment_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `payment_requests` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `request_uuid` varchar(64) NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `installment_id` bigint(20) unsigned DEFAULT NULL,
  `contract_id` bigint(20) unsigned DEFAULT NULL,
  `quote_uuid` varchar(64) DEFAULT NULL,
  `selection_json` longtext DEFAULT NULL,
  `request_hash` char(64) NOT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'processing',
  `payment_id` bigint(20) unsigned DEFAULT NULL,
  `payment_group_id` bigint(20) unsigned DEFAULT NULL,
  `response_code` varchar(60) DEFAULT NULL,
  `error_message` text DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `completed_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_payment_requests_uuid` (`request_uuid`),
  KEY `idx_payment_requests_installment` (`installment_id`),
  KEY `idx_payment_requests_payment` (`payment_id`),
  KEY `idx_payment_requests_group` (`payment_group_id`),
  KEY `idx_payment_requests_contract` (`contract_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `system_outbox`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `system_outbox` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `event_type` varchar(80) NOT NULL,
  `aggregate_type` varchar(80) DEFAULT NULL,
  `aggregate_id` bigint(20) unsigned DEFAULT NULL,
  `payload_json` longtext NOT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'pending',
  `attempts` int(10) unsigned NOT NULL DEFAULT 0,
  `max_attempts` int(10) unsigned NOT NULL DEFAULT 5,
  `last_error` text DEFAULT NULL,
  `next_attempt_at` datetime DEFAULT NULL,
  `processed_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_system_outbox_status` (`status`,`next_attempt_at`,`id`),
  KEY `idx_system_outbox_aggregate` (`aggregate_type`,`aggregate_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
  DROP TABLE IF EXISTS `customer_automation_events`;
  /*!40101 SET @saved_cs_client     = @@character_set_client */;
  /*!40101 SET character_set_client = utf8 */;
  CREATE TABLE `customer_automation_events` (
    `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    `event_key` varchar(190) NOT NULL,
    `event_type` varchar(60) NOT NULL,
    `customer_id` bigint(20) unsigned NOT NULL,
    `contract_id` bigint(20) unsigned NOT NULL,
    `installment_id` bigint(20) unsigned NOT NULL,
    `event_id` bigint(20) unsigned DEFAULT NULL,
    `payload_json` longtext NOT NULL,
    `created_at` datetime NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_customer_automation_event_key` (`event_key`),
    KEY `idx_customer_automation_customer_date` (`customer_id`,`created_at`,`id`),
    KEY `idx_customer_automation_installment` (`installment_id`,`event_type`)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
  /*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `payment_corrections`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `payment_corrections` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `payment_id` bigint(20) unsigned NOT NULL,
  `installment_id` bigint(20) unsigned DEFAULT NULL,
  `contract_id` bigint(20) unsigned NOT NULL,
  `customer_id` bigint(20) unsigned NOT NULL,
  `reason` text NOT NULL,
  `snapshot_json` longtext NOT NULL,
  `corrected_by` bigint(20) unsigned NOT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_payment_correction` (`payment_id`),
  KEY `idx_payment_correction_installment` (`installment_id`),
  KEY `fk_correction_admin` (`corrected_by`),
  CONSTRAINT `fk_correction_admin` FOREIGN KEY (`corrected_by`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_correction_payment` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `payment_receipts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `payment_receipts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `payment_id` bigint(20) unsigned NOT NULL,
  `installment_id` bigint(20) unsigned NOT NULL,
  `contract_id` bigint(20) unsigned NOT NULL,
  `customer_id` bigint(20) unsigned NOT NULL,
  `amount` decimal(18,2) NOT NULL,
  `receipt_path` varchar(255) NOT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'pending',
  `review_note` text DEFAULT NULL,
  `reviewed_by` bigint(20) unsigned DEFAULT NULL,
  `submitted_at` datetime NOT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_payment_receipts_status` (`status`),
  KEY `idx_payment_receipts_customer` (`customer_id`),
  KEY `fk_payment_receipts_payment` (`payment_id`),
  KEY `fk_payment_receipts_installment` (`installment_id`),
  KEY `fk_payment_receipts_contract` (`contract_id`),
  KEY `fk_payment_receipts_reviewer` (`reviewed_by`),
  CONSTRAINT `fk_payment_receipts_contract` FOREIGN KEY (`contract_id`) REFERENCES `contracts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_payment_receipts_customer` FOREIGN KEY (`customer_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_payment_receipts_installment` FOREIGN KEY (`installment_id`) REFERENCES `installments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_payment_receipts_payment` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_payment_receipts_reviewer` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `payments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `payments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `installment_id` bigint(20) unsigned DEFAULT NULL,
  `payment_group_id` bigint(20) unsigned DEFAULT NULL,
  `contract_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `amount` decimal(18,2) NOT NULL,
  `method` varchar(30) NOT NULL,
  `status` varchar(30) NOT NULL,
  `gateway_track_id` varchar(100) DEFAULT NULL,
  `gateway_ref_id` varchar(100) DEFAULT NULL,
  `description` varchar(255) DEFAULT NULL,
  `payment_date` date DEFAULT NULL,
  `calculated_penalty` decimal(18,2) NOT NULL DEFAULT 0.00,
  `calculated_reward` decimal(18,2) NOT NULL DEFAULT 0.00,
  `principal_applied` decimal(18,2) DEFAULT NULL,
  `normal_penalty_applied` decimal(18,2) DEFAULT NULL,
  `legal_penalty_applied` decimal(18,2) DEFAULT NULL,
  `reward_applied` decimal(18,2) DEFAULT NULL,
  `remaining_before_payment` decimal(18,2) DEFAULT NULL,
  `remaining_after_payment` decimal(18,2) DEFAULT NULL,
  `settlement_quote_uuid` varchar(64) DEFAULT NULL,
  `payment_type` varchar(40) NOT NULL DEFAULT 'installment',
  `is_corrected` tinyint(1) NOT NULL DEFAULT 0,
  `correction_reason` text DEFAULT NULL,
  `corrected_at` datetime DEFAULT NULL,
  `corrected_by` bigint(20) unsigned DEFAULT NULL,
  `correction_snapshot_json` longtext DEFAULT NULL,
  `paid_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_gateway_track` (`gateway_track_id`),
  KEY `idx_payment_paid_at` (`paid_at`),
  KEY `idx_payment_contract` (`contract_id`),
  KEY `idx_payment_contract_status` (`contract_id`,`status`,`is_corrected`,`id`),
  KEY `fk_payment_installment` (`installment_id`),
  KEY `fk_payment_user` (`user_id`),
  CONSTRAINT `fk_payment_contract` FOREIGN KEY (`contract_id`) REFERENCES `contracts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_payment_installment` FOREIGN KEY (`installment_id`) REFERENCES `installments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_payment_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `penalties`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `penalties` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `installment_id` bigint(20) unsigned NOT NULL,
  `type` varchar(30) NOT NULL,
  `amount` decimal(18,2) NOT NULL DEFAULT 0.00,
  `percent` decimal(8,4) DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_penalty_installment` (`installment_id`),
  KEY `fk_penalty_user` (`created_by`),
  CONSTRAINT `fk_penalty_installment` FOREIGN KEY (`installment_id`) REFERENCES `installments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_penalty_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `profile_update_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `profile_update_requests` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `payload_json` longtext NOT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'pending',
  `reviewed_by` bigint(20) unsigned DEFAULT NULL,
  `review_notes` text DEFAULT NULL,
  `reviewed_fields_json` longtext DEFAULT NULL,
  `rejected_fields_json` longtext DEFAULT NULL,
  `current_snapshot_json` longtext DEFAULT NULL,
  `customer_response` text DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_profile_request_status` (`status`),
  KEY `idx_profile_request_status_created` (`status`,`created_at`,`id`),
  KEY `idx_profile_request_user` (`user_id`),
  KEY `fk_profile_request_reviewer` (`reviewed_by`),
  CONSTRAINT `fk_profile_request_reviewer` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_profile_request_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `system_plugin_logs`;
DROP TABLE IF EXISTS `system_plugin_role_permissions`;
DROP TABLE IF EXISTS `system_plugin_permissions`;
DROP TABLE IF EXISTS `system_plugin_migrations`;
DROP TABLE IF EXISTS `system_plugins`;
CREATE TABLE `system_plugins` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `plugin_id` varchar(100) NOT NULL,
  `name` varchar(190) NOT NULL,
  `description` text DEFAULT NULL,
  `version` varchar(40) NOT NULL,
  `path` varchar(255) NOT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'discovered',
  `installed_at` datetime DEFAULT NULL,
  `activated_at` datetime DEFAULT NULL,
  `deactivated_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `installed_by` bigint(20) unsigned DEFAULT NULL,
  `last_error` text DEFAULT NULL,
  `manifest_json` longtext DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_system_plugins_plugin_id` (`plugin_id`),
  KEY `idx_system_plugins_status` (`status`),
  KEY `idx_system_plugins_installed_by` (`installed_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `system_plugin_migrations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `plugin_id` varchar(100) NOT NULL,
  `migration_name` varchar(190) NOT NULL,
  `batch` int(10) unsigned NOT NULL DEFAULT 1,
  `checksum` char(64) NOT NULL,
  `executed_at` datetime DEFAULT NULL,
  `execution_time_ms` int(10) unsigned NOT NULL DEFAULT 0,
  `status` varchar(30) NOT NULL DEFAULT 'running',
  `error_message` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_system_plugin_migration` (`plugin_id`,`migration_name`),
  KEY `idx_system_plugin_migrations_status` (`status`),
  KEY `idx_system_plugin_migrations_executed_at` (`executed_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `system_plugin_permissions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `plugin_id` varchar(100) NOT NULL,
  `permission_key` varchar(190) NOT NULL,
  `label` varchar(190) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_system_plugin_permission` (`plugin_id`,`permission_key`),
  KEY `idx_system_plugin_permissions_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `system_plugin_role_permissions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `plugin_id` varchar(100) NOT NULL,
  `permission_key` varchar(190) NOT NULL,
  `role` varchar(40) NOT NULL,
  `is_allowed` tinyint(1) NOT NULL DEFAULT 0,
  `granted_by` bigint(20) unsigned DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_system_plugin_role_permission` (`plugin_id`,`permission_key`,`role`),
  KEY `idx_system_plugin_role_permissions_role` (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `system_plugin_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `plugin_id` varchar(100) NOT NULL,
  `log_level` varchar(20) NOT NULL,
  `log_type` varchar(50) NOT NULL,
  `message` text NOT NULL,
  `context_json` longtext DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_system_plugin_logs_plugin` (`plugin_id`),
  KEY `idx_system_plugin_logs_level` (`log_level`),
  KEY `idx_system_plugin_logs_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO `system_plugin_permissions` (`plugin_id`,`permission_key`,`label`,`is_active`,`created_at`) VALUES
('core','view_plugins','مشاهده پلاگین‌ها',1,NOW()),
('core','manage_plugins','مدیریت پلاگین‌ها',1,NOW()),
('core','install_plugins','نصب پلاگین‌ها',1,NOW()),
('core','activate_plugins','فعال‌سازی پلاگین‌ها',1,NOW()),
('core','deactivate_plugins','غیرفعال‌سازی پلاگین‌ها',1,NOW()),
('core','update_plugins','بروزرسانی پلاگین‌ها',1,NOW()),
('core','uninstall_plugins','حذف پلاگین‌ها',1,NOW()),
('core','purge_plugin_data','حذف کامل داده پلاگین',1,NOW());
DROP TABLE IF EXISTS `user_medal_history`;
DROP TABLE IF EXISTS `user_medals`;
DROP TABLE IF EXISTS `medal_definitions`;
DROP TABLE IF EXISTS `installment_bulk_operations`;
DROP TABLE IF EXISTS `settlement_quotes`;
DROP TABLE IF EXISTS `payment_allocations`;
DROP TABLE IF EXISTS `payment_groups`;
DROP TABLE IF EXISTS `contract_document_versions`;
DROP TABLE IF EXISTS `contract_deletion_archives`;
CREATE TABLE `contract_deletion_archives` (`id` bigint(20) unsigned NOT NULL AUTO_INCREMENT, `contract_id` bigint(20) unsigned NOT NULL, `contract_number` varchar(80) NOT NULL, `customer_id` bigint(20) unsigned NOT NULL, `deletion_reason` text NOT NULL, `gateway_warning` text DEFAULT NULL, `corrected_payment_count` int(10) unsigned NOT NULL DEFAULT 0, `snapshot_json` longtext NOT NULL, `deleted_by` bigint(20) unsigned DEFAULT NULL, `created_at` datetime NOT NULL, PRIMARY KEY (`id`), UNIQUE KEY `uq_contract_deletion_archive` (`contract_id`,`created_at`), KEY `idx_contract_deletion_archives_customer` (`customer_id`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
DROP TABLE IF EXISTS `contract_duplicate_repairs`;
CREATE TABLE `contract_duplicate_repairs` (`id` bigint(20) unsigned NOT NULL AUTO_INCREMENT, `canonical_contract_id` bigint(20) unsigned NOT NULL, `duplicate_contract_id` bigint(20) unsigned NOT NULL, `action` varchar(40) NOT NULL, `confidence` varchar(20) NOT NULL, `snapshot_json` longtext DEFAULT NULL, `repaired_by` bigint(20) unsigned DEFAULT NULL, `created_at` datetime NOT NULL, PRIMARY KEY (`id`), UNIQUE KEY `uq_contract_duplicate_repair` (`duplicate_contract_id`), KEY `idx_contract_duplicate_canonical` (`canonical_contract_id`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `backup_logs` (`id` bigint(20) unsigned NOT NULL AUTO_INCREMENT, `user_id` bigint(20) unsigned DEFAULT NULL, `action` varchar(40) NOT NULL, `file_name` varchar(255) DEFAULT NULL, `status` varchar(40) NOT NULL, `message` text DEFAULT NULL, `created_at` datetime NOT NULL, PRIMARY KEY (`id`), KEY `idx_backup_logs_user` (`user_id`), KEY `idx_backup_logs_action` (`action`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `contract_templates` (`id` bigint(20) unsigned NOT NULL AUTO_INCREMENT, `name` varchar(190) NOT NULL, `description` text DEFAULT NULL, `status` varchar(30) NOT NULL DEFAULT 'active', `current_version_id` bigint(20) unsigned DEFAULT NULL, `created_by` bigint(20) unsigned DEFAULT NULL, `created_at` datetime NOT NULL, `updated_at` datetime DEFAULT NULL, PRIMARY KEY (`id`), KEY `idx_contract_templates_status` (`status`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `contract_template_versions` (`id` bigint(20) unsigned NOT NULL AUTO_INCREMENT, `template_id` bigint(20) unsigned NOT NULL, `version_number` int(10) unsigned NOT NULL, `body_source` longtext NOT NULL, `body_format` varchar(30) NOT NULL DEFAULT 'plain_text_v1', `content_hash` char(64) NOT NULL, `change_reason` text DEFAULT NULL, `status` varchar(30) NOT NULL DEFAULT 'draft', `created_by` bigint(20) unsigned DEFAULT NULL, `created_at` datetime NOT NULL, `published_by` bigint(20) unsigned DEFAULT NULL, `published_at` datetime DEFAULT NULL, `superseded_at` datetime DEFAULT NULL, `archived_at` datetime DEFAULT NULL, `archived_by` bigint(20) unsigned DEFAULT NULL, PRIMARY KEY (`id`), UNIQUE KEY `uq_contract_template_version` (`template_id`,`version_number`), KEY `idx_contract_template_versions_status` (`template_id`,`status`,`version_number`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `contract_template_audit_logs` (`id` bigint(20) unsigned NOT NULL AUTO_INCREMENT, `action` varchar(80) NOT NULL, `actor_id` bigint(20) unsigned DEFAULT NULL, `template_id` bigint(20) unsigned DEFAULT NULL, `version_id` bigint(20) unsigned DEFAULT NULL, `old_values_json` longtext DEFAULT NULL, `new_values_json` longtext DEFAULT NULL, `reason` text DEFAULT NULL, `ip_address` varchar(45) DEFAULT NULL, `created_at` datetime NOT NULL, PRIMARY KEY (`id`), KEY `idx_contract_template_audit_created` (`created_at`), KEY `idx_contract_template_audit_template` (`template_id`,`version_id`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `contract_document_rebuild_jobs` (`id` bigint(20) unsigned NOT NULL AUTO_INCREMENT, `target_template_version_id` bigint(20) unsigned NOT NULL, `status` varchar(30) NOT NULL DEFAULT 'pending', `total_documents` int(10) unsigned NOT NULL DEFAULT 0, `processed_documents` int(10) unsigned NOT NULL DEFAULT 0, `failed_documents` int(10) unsigned NOT NULL DEFAULT 0, `last_contract_id` bigint(20) unsigned NOT NULL DEFAULT 0, `failure_report_json` longtext DEFAULT NULL, `created_by` bigint(20) unsigned DEFAULT NULL, `created_at` datetime NOT NULL, `started_at` datetime DEFAULT NULL, `completed_at` datetime DEFAULT NULL, `updated_at` datetime DEFAULT NULL, PRIMARY KEY (`id`), KEY `idx_contract_rebuild_status` (`status`,`id`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT IGNORE INTO `contract_templates` (`id`,`name`,`description`,`status`,`created_at`) VALUES (1,'قالب اصلی قرارداد','قالب پیش فرض اسناد قرارداد','active',NOW());
CREATE TABLE `contract_document_versions` (`id` bigint(20) unsigned NOT NULL AUTO_INCREMENT, `contract_id` bigint(20) unsigned NOT NULL, `template_version_id` bigint(20) unsigned DEFAULT NULL, `version_number` int(10) unsigned NOT NULL, `rendered_title` varchar(190) DEFAULT NULL, `rendered_header` text DEFAULT NULL, `rendered_body` longtext NOT NULL, `source` varchar(30) NOT NULL DEFAULT 'generated', `checksum` char(64) NOT NULL, `is_published` tinyint(1) NOT NULL DEFAULT 1, `is_finalized` tinyint(1) NOT NULL DEFAULT 0, `generated_by` bigint(20) unsigned DEFAULT NULL, `created_at` datetime NOT NULL, PRIMARY KEY (`id`), UNIQUE KEY `uq_contract_document_version` (`contract_id`,`version_number`), KEY `idx_contract_document_versions_published` (`contract_id`,`is_published`,`version_number`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `settlement_quotes` (`id` bigint(20) unsigned NOT NULL AUTO_INCREMENT, `quote_uuid` varchar(64) NOT NULL, `actor_id` bigint(20) unsigned DEFAULT NULL, `customer_id` bigint(20) unsigned NOT NULL, `contract_id` bigint(20) unsigned NOT NULL, `scope` varchar(20) NOT NULL DEFAULT 'selected', `selected_installment_ids_json` longtext NOT NULL, `calculation_date` date NOT NULL, `calculated_at` datetime NOT NULL, `principal_total` decimal(18,2) NOT NULL DEFAULT 0.00, `normal_penalty_total` decimal(18,2) NOT NULL DEFAULT 0.00, `legal_penalty_total` decimal(18,2) NOT NULL DEFAULT 0.00, `reward_total` decimal(18,2) NOT NULL DEFAULT 0.00, `final_payable` decimal(18,2) NOT NULL DEFAULT 0.00, `snapshot_hash` char(64) NOT NULL, `calculation_version` varchar(120) NOT NULL, `status` varchar(30) NOT NULL DEFAULT 'open', `expires_at` datetime NOT NULL, `used_at` datetime DEFAULT NULL, `payment_group_id` bigint(20) unsigned DEFAULT NULL, `created_at` datetime NOT NULL, PRIMARY KEY (`id`), UNIQUE KEY `uq_settlement_quotes_uuid` (`quote_uuid`), KEY `idx_settlement_quotes_contract_status` (`contract_id`,`status`,`expires_at`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `payment_groups` (`id` bigint(20) unsigned NOT NULL AUTO_INCREMENT, `group_number` varchar(80) NOT NULL, `contract_id` bigint(20) unsigned NOT NULL, `customer_id` bigint(20) unsigned NOT NULL, `created_by` bigint(20) unsigned DEFAULT NULL, `requested_amount` decimal(18,2) NOT NULL, `allocated_amount` decimal(18,2) NOT NULL DEFAULT 0.00, `method` varchar(30) NOT NULL DEFAULT 'manual', `status` varchar(30) NOT NULL DEFAULT 'paid', `gateway_track_id` varchar(100) DEFAULT NULL, `idempotency_key` varchar(120) DEFAULT NULL, `quote_uuid` varchar(64) DEFAULT NULL, `payment_request_uuid` varchar(64) DEFAULT NULL, `allocation_scope` varchar(20) NOT NULL DEFAULT 'selected', `description` text DEFAULT NULL, `selection_json` longtext DEFAULT NULL, `allocation_json` longtext DEFAULT NULL, `created_at` datetime NOT NULL, `completed_at` datetime DEFAULT NULL, PRIMARY KEY (`id`), UNIQUE KEY `uq_payment_groups_number` (`group_number`), UNIQUE KEY `uq_payment_groups_idempotency` (`idempotency_key`), KEY `idx_payment_groups_contract` (`contract_id`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
ALTER TABLE `payment_groups` ADD COLUMN `gateway_verified_amount` bigint(20) unsigned DEFAULT NULL AFTER `gateway_track_id`, ADD COLUMN `gateway_ref_id` varchar(100) DEFAULT NULL AFTER `gateway_verified_amount`, ADD COLUMN `reconciliation_reason` varchar(255) DEFAULT NULL AFTER `gateway_ref_id`, ADD INDEX `idx_payment_groups_review_queue` (`status`, `created_at`);
CREATE TABLE `payment_allocations` (`id` bigint(20) unsigned NOT NULL AUTO_INCREMENT, `payment_group_id` bigint(20) unsigned NOT NULL, `payment_id` bigint(20) unsigned NOT NULL, `contract_id` bigint(20) unsigned NOT NULL, `installment_id` bigint(20) unsigned NOT NULL, `allocated_amount` decimal(18,2) NOT NULL, `principal_applied` decimal(18,2) NOT NULL DEFAULT 0.00, `normal_penalty_applied` decimal(18,2) NOT NULL DEFAULT 0.00, `legal_penalty_applied` decimal(18,2) NOT NULL DEFAULT 0.00, `reward_applied` decimal(18,2) NOT NULL DEFAULT 0.00, `remaining_before` decimal(18,2) NOT NULL DEFAULT 0.00, `remaining_after` decimal(18,2) NOT NULL DEFAULT 0.00, `status_after` varchar(30) DEFAULT NULL, `quote_uuid` varchar(64) DEFAULT NULL, `reversal_of_allocation_id` bigint(20) unsigned DEFAULT NULL, `is_reversal` tinyint(1) NOT NULL DEFAULT 0, `created_at` datetime NOT NULL, PRIMARY KEY (`id`), KEY `idx_payment_allocations_group_installment` (`payment_group_id`,`installment_id`,`is_reversal`), KEY `idx_payment_allocations_payment` (`payment_id`), CONSTRAINT `fk_payment_allocation_group` FOREIGN KEY (`payment_group_id`) REFERENCES `payment_groups` (`id`) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `installment_bulk_operations` (`id` bigint(20) unsigned NOT NULL AUTO_INCREMENT, `operation_number` varchar(80) NOT NULL, `contract_id` bigint(20) unsigned NOT NULL, `operation_type` varchar(40) NOT NULL, `installment_ids_json` longtext NOT NULL, `old_snapshot_json` longtext DEFAULT NULL, `new_snapshot_json` longtext DEFAULT NULL, `reason` text NOT NULL, `performed_by` bigint(20) unsigned DEFAULT NULL, `created_at` datetime NOT NULL, PRIMARY KEY (`id`), UNIQUE KEY `uq_installment_bulk_operation_number` (`operation_number`), KEY `idx_installment_bulk_operations_contract` (`contract_id`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `medal_definitions` (`id` bigint(20) unsigned NOT NULL AUTO_INCREMENT, `slug` varchar(100) NOT NULL, `title` varchar(190) NOT NULL, `short_description` varchar(255) DEFAULT NULL, `full_description` text DEFAULT NULL, `how_to_earn` text DEFAULT NULL, `icon_key` varchar(50) NOT NULL DEFAULT 'award', `icon_path` varchar(255) DEFAULT NULL, `color` varchar(20) NOT NULL DEFAULT '#f59e0b', `category` varchar(30) NOT NULL DEFAULT 'activity', `points` int(11) NOT NULL DEFAULT 0, `award_type` varchar(30) NOT NULL DEFAULT 'automatic', `behavior_type` varchar(30) NOT NULL DEFAULT 'permanent', `revocation_behavior` varchar(30) NOT NULL DEFAULT 'never', `reactivation_behavior` varchar(30) NOT NULL DEFAULT 'restore', `criteria_type` varchar(50) DEFAULT NULL, `criteria_json` longtext DEFAULT NULL, `is_repeatable` tinyint(1) NOT NULL DEFAULT 0, `maximum_awards` int(10) unsigned DEFAULT NULL, `is_active` tinyint(1) NOT NULL DEFAULT 1, `sort_order` int(11) NOT NULL DEFAULT 0, `created_by` bigint(20) unsigned DEFAULT NULL, `created_at` datetime NOT NULL, `updated_at` datetime DEFAULT NULL, `last_evaluated_at` datetime DEFAULT NULL, `archived_at` datetime DEFAULT NULL, PRIMARY KEY (`id`), UNIQUE KEY `uq_medal_definition_slug` (`slug`), KEY `idx_medal_definitions_active_sort` (`is_active`,`sort_order`), KEY `idx_medal_definitions_behavior` (`behavior_type`,`revocation_behavior`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `user_medals` (`id` bigint(20) unsigned NOT NULL AUTO_INCREMENT, `user_id` bigint(20) unsigned NOT NULL, `medal_definition_id` bigint(20) unsigned NOT NULL, `source` varchar(30) NOT NULL DEFAULT 'automatic', `note` text DEFAULT NULL, `related_contract_id` bigint(20) unsigned DEFAULT NULL, `related_payment_id` bigint(20) unsigned DEFAULT NULL, `awarded_by` bigint(20) unsigned DEFAULT NULL, `awarded_at` datetime NOT NULL, `revoked_at` datetime DEFAULT NULL, `revoked_by` bigint(20) unsigned DEFAULT NULL, `revoke_reason` text DEFAULT NULL, `created_at` datetime NOT NULL, PRIMARY KEY (`id`), KEY `idx_user_medals_user_active` (`user_id`,`revoked_at`), KEY `idx_user_medals_definition` (`medal_definition_id`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `user_medal_history` (`id` bigint(20) unsigned NOT NULL AUTO_INCREMENT, `user_medal_id` bigint(20) unsigned NOT NULL, `action` varchar(30) NOT NULL, `reason` text DEFAULT NULL, `performed_by` bigint(20) unsigned DEFAULT NULL, `snapshot_json` longtext DEFAULT NULL, `created_at` datetime NOT NULL, PRIMARY KEY (`id`), KEY `idx_user_medal_history_medal` (`user_medal_id`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO `medal_definitions` (`slug`,`title`,`short_description`,`icon_key`,`color`,`category`,`points`,`criteria_type`,`criteria_json`,`sort_order`,`created_at`) VALUES
('first-contract','اولین قرارداد','اولین قرارداد اقساطی شما','file-text','#2563eb','contract',10,'contract_count','{"minimum":1}',10,NOW()),
('first-payment','اولین پرداخت موفق','اولین پرداخت موفق ثبت شد','check-circle','#16a34a','payment',15,'payment_count','{"minimum":1}',20,NOW()),
('on-time-payment','پرداخت به‌موقع','پرداخت در موعد انجام شد','clock','#0f766e','early_payment',20,'on_time_count','{"minimum":1}',30,NOW()),
('five-on-time-payments','۵ پرداخت به‌موقع','پنج پرداخت خوش‌حسابانه','award','#d97706','early_payment',50,'on_time_count','{"minimum":5}',40,NOW()),
('early-payment','پرداخت زودهنگام','پرداخت پیش از سررسید','zap','#0891b2','early_payment',25,'early_payment_count','{"minimum":1}',35,NOW()),
('five-early-payments','۵ قسط زودتر از موعد','پنج پرداخت زودهنگام','trending-up','#0284c7','early_payment',55,'early_payment_count','{"minimum":5}',45,NOW()),
('ten-on-time-payments','۱۰ پرداخت به‌موقع','ده پرداخت خوش‌حسابانه','star','#ca8a04','early_payment',90,'on_time_count','{"minimum":10}',47,NOW()),
('first-settlement','تسویه اولین قرارداد','اولین قرارداد تسویه شد','shield-check','#7c3aed','settlement',60,'completed_contract_count','{"minimum":1}',50,NOW()),
('early-settlement','تسویه زودهنگام قرارداد','تسویه پیش از موعد','fast-forward','#9333ea','settlement',90,'early_settlement_count','{"minimum":1}',55,NOW()),
('three-successful-contracts','۳ قرارداد موفق','سه قرارداد غیرلغوشده','layers','#4f46e5','contract',45,'contract_count','{"minimum":3}',58,NOW()),
('ten-successful-contracts','۱۰ قرارداد موفق','ده قرارداد غیرلغوشده','briefcase','#3730a3','contract',120,'contract_count','{"minimum":10}',59,NOW()),
('loyal-customer','مشتری وفادار','پنج قرارداد موفق','heart','#db2777','loyalty',80,'contract_count','{"minimum":5}',60,NOW()),
('no-overdue','بدون معوقه','اقساط معوق ندارید','shield','#16a34a','activity',35,'overdue_count','{"maximum":0}',65,NOW()),
('special-customer','مشتری ویژه','امتیاز ویژه مشتری','crown','#be123c','special',150,NULL,'{}',70,NOW());
UPDATE `medal_definitions` SET `behavior_type` = 'reversible', `revocation_behavior` = 'automatic', `reactivation_behavior` = 'restore' WHERE `slug` = 'no-overdue';
DROP TABLE IF EXISTS `settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `settings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(120) NOT NULL,
  `setting_value` longtext DEFAULT NULL,
  `is_secret` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_setting_key` (`setting_key`)
) ENGINE=InnoDB AUTO_INCREMENT=132 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `role` varchar(30) NOT NULL,
  `username` varchar(100) DEFAULT NULL,
  `full_name` varchar(190) NOT NULL,
  `father_name` varchar(190) DEFAULT NULL,
  `issued_from` varchar(190) DEFAULT NULL,
  `national_id` varchar(20) DEFAULT NULL,
  `mobile` varchar(20) DEFAULT NULL,
  `secondary_phone` varchar(30) DEFAULT NULL,
  `email` varchar(190) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `avatar_key` varchar(40) DEFAULT NULL,
  `avatar_path` varchar(500) DEFAULT NULL,
  `avatar_version` bigint(20) unsigned NOT NULL DEFAULT 0,
  `avatar_updated_at` datetime DEFAULT NULL,
  `avatar_category` varchar(40) DEFAULT NULL,
  `avatar_source` varchar(30) NOT NULL DEFAULT 'fallback',
  `avatar_locked` tinyint(1) NOT NULL DEFAULT 0,
  `avatar_suggestion_reason` varchar(255) DEFAULT NULL,
  `department` varchar(40) DEFAULT NULL,
  `is_department_manager` tinyint(1) NOT NULL DEFAULT 0,
  `password_hash` varchar(255) NOT NULL,
  `customer_password_mode` varchar(12) DEFAULT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'active',
  `archived_at` datetime DEFAULT NULL,
  `archived_by` bigint(20) unsigned DEFAULT NULL,
  `archive_reason` text DEFAULT NULL,
  `restored_at` datetime DEFAULT NULL,
  `last_login_at` datetime DEFAULT NULL,
  `tour_completed_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_username` (`username`),
  UNIQUE KEY `uq_users_national_id` (`national_id`),
  UNIQUE KEY `uq_users_mobile` (`mobile`),
  KEY `idx_users_role_status` (`role`,`status`),
  KEY `idx_users_role_archived` (`role`,`archived_at`,`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `auth_login_attempts`;
CREATE TABLE `auth_login_attempts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `scope_type` varchar(20) NOT NULL,
  `scope_hash` char(64) NOT NULL,
  `failed_count` int(10) unsigned NOT NULL DEFAULT 0,
  `first_failed_at` datetime DEFAULT NULL,
  `last_failed_at` datetime DEFAULT NULL,
  `locked_until` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_auth_login_attempt_scope` (`scope_type`,`scope_hash`),
  KEY `idx_auth_login_attempt_lock` (`locked_until`),
  KEY `idx_auth_login_attempt_last_failure` (`last_failed_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
DROP TABLE IF EXISTS `contract_requests`;
CREATE TABLE `contract_requests` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `request_uuid` varchar(64) NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `request_hash` char(64) NOT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'processing',
  `contract_id` bigint(20) unsigned DEFAULT NULL,
  `error_message` text DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `completed_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_contract_requests_uuid` (`request_uuid`),
  KEY `idx_contract_requests_contract` (`contract_id`),
  KEY `idx_contract_requests_status` (`status`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- V1.5.0 legal policy, internal workflow and immutable-document metadata.
CREATE TABLE IF NOT EXISTS `legal_policy_versions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `policy_code` varchar(64) NOT NULL DEFAULT 'default',
  `version_number` int unsigned NOT NULL,
  `policy_json` longtext NOT NULL,
  `approved_by` bigint unsigned DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_legal_policy_version` (`policy_code`,`version_number`),
  KEY `idx_legal_policy_active` (`policy_code`,`is_active`,`version_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `contract_legal_policy_snapshots` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `contract_id` bigint unsigned NOT NULL,
  `policy_version_id` bigint unsigned DEFAULT NULL,
  `policy_version_number` int unsigned NOT NULL DEFAULT 0,
  `policy_json` longtext NOT NULL,
  `source` varchar(40) NOT NULL DEFAULT 'legacy_review_required',
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_contract_legal_policy_snapshot` (`contract_id`),
  KEY `idx_contract_legal_policy_version` (`policy_version_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `legal_case_requests` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `request_uuid` varchar(64) NOT NULL,
  `contract_id` bigint unsigned NOT NULL,
  `legal_case_id` bigint unsigned DEFAULT NULL,
  `requested_by` bigint unsigned NOT NULL,
  `payload_hash` char(64) NOT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_legal_case_request_uuid` (`request_uuid`),
  KEY `idx_legal_case_request_contract` (`contract_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `legal_documents` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `document_uuid` varchar(64) NOT NULL,
  `request_uuid` varchar(64) NOT NULL,
  `legal_case_id` bigint unsigned NOT NULL,
  `contract_id` bigint unsigned NOT NULL,
  `document_type` varchar(40) NOT NULL,
  `title` varchar(190) NOT NULL,
  `body` longtext NOT NULL,
  `document_status` varchar(50) NOT NULL DEFAULT 'internal_draft',
  `deadline_date` date DEFAULT NULL,
  `policy_snapshot_json` longtext DEFAULT NULL,
  `debt_snapshot_json` longtext DEFAULT NULL,
  `external_reference` varchar(190) DEFAULT NULL,
  `external_authority` varchar(190) DEFAULT NULL,
  `external_submitted_at` date DEFAULT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `externally_confirmed_by` bigint unsigned DEFAULT NULL,
  `externally_confirmed_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_legal_document_uuid` (`document_uuid`),
  UNIQUE KEY `uq_legal_document_request` (`request_uuid`),
  KEY `idx_legal_document_case` (`legal_case_id`,`document_status`),
  KEY `idx_legal_document_contract` (`contract_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `legal_case_costs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `cost_uuid` varchar(64) NOT NULL,
  `legal_case_id` bigint unsigned DEFAULT NULL,
  `contract_id` bigint unsigned NOT NULL,
  `source_legal_log_id` bigint unsigned DEFAULT NULL,
  `category` varchar(100) NOT NULL,
  `title` varchar(190) NOT NULL,
  `amount_toman` bigint NOT NULL,
  `paid_amount_toman` bigint NOT NULL DEFAULT 0,
  `cost_date` date NOT NULL,
  `payment_status` varchar(30) NOT NULL DEFAULT 'pending',
  `approval_status` varchar(30) NOT NULL DEFAULT 'pending_approval',
  `paid_by` bigint unsigned DEFAULT NULL,
  `reimburse_lawyer_id` bigint unsigned DEFAULT NULL,
  `chargeable_to_customer` tinyint(1) NOT NULL DEFAULT 1,
  `description` text DEFAULT NULL,
  `external_reference` varchar(190) DEFAULT NULL,
  `attachment_path` varchar(255) DEFAULT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `approved_by` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `approved_at` datetime DEFAULT NULL,
  `reversed_at` datetime DEFAULT NULL,
  `reversal_reason` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_legal_case_cost_uuid` (`cost_uuid`),
  UNIQUE KEY `uq_legal_case_cost_source_log` (`source_legal_log_id`),
  KEY `idx_legal_case_cost_contract_status` (`contract_id`,`approval_status`,`payment_status`),
  KEY `idx_legal_case_cost_case_date` (`legal_case_id`,`cost_date`),
  KEY `idx_legal_cost_reimburse_lawyer` (`reimburse_lawyer_id`,`approval_status`,`cost_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `legal_cost_payment_allocations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `payment_group_id` bigint unsigned NOT NULL,
  `payment_id` bigint unsigned NOT NULL,
  `legal_case_cost_id` bigint unsigned NOT NULL,
  `contract_id` bigint unsigned NOT NULL,
  `allocated_amount_toman` bigint NOT NULL,
  `reversal_of_allocation_id` bigint unsigned DEFAULT NULL,
  `is_reversal` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_legal_cost_payment_group` (`payment_group_id`),
  KEY `idx_legal_cost_payment_cost` (`legal_case_cost_id`,`is_reversal`),
  UNIQUE KEY `uq_legal_cost_payment_source` (`payment_id`,`legal_case_cost_id`,`is_reversal`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `legal_cost_disbursements` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `disbursement_uuid` varchar(64) NOT NULL,
  `legal_case_cost_id` bigint unsigned NOT NULL,
  `contract_id` bigint unsigned NOT NULL,
  `amount_toman` bigint NOT NULL,
  `recipient` varchar(190) NOT NULL,
  `payment_reference` varchar(190) DEFAULT NULL,
  `paid_at` date NOT NULL,
  `note` text DEFAULT NULL,
  `idempotency_key` varchar(64) NOT NULL,
  `is_reversal` tinyint(1) NOT NULL DEFAULT 0,
  `reversal_of_id` bigint unsigned DEFAULT NULL,
  `reversal_reason` text DEFAULT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_legal_cost_disbursement_uuid` (`disbursement_uuid`),
  UNIQUE KEY `uq_legal_cost_disbursement_request` (`idempotency_key`),
  UNIQUE KEY `uq_legal_cost_disbursement_reversal` (`reversal_of_id`),
  KEY `idx_legal_cost_disbursement_cost` (`legal_case_cost_id`,`id`),
  KEY `idx_legal_cost_disbursement_contract` (`contract_id`,`paid_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `legal_lawyer_payment_batches` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `batch_uuid` varchar(64) NOT NULL,
  `lawyer_id` bigint unsigned NOT NULL,
  `amount_toman` bigint NOT NULL,
  `paid_at` date NOT NULL,
  `payment_reference` varchar(190) DEFAULT NULL,
  `note` text DEFAULT NULL,
  `idempotency_key` varchar(64) NOT NULL,
  `request_fingerprint` char(64) NOT NULL,
  `is_reversal` tinyint(1) NOT NULL DEFAULT 0,
  `reversal_of_batch_id` bigint unsigned DEFAULT NULL,
  `reversal_reason` text DEFAULT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_legal_lawyer_batch_uuid` (`batch_uuid`),
  UNIQUE KEY `uq_legal_lawyer_batch_request` (`idempotency_key`),
  UNIQUE KEY `uq_legal_lawyer_batch_reversal` (`reversal_of_batch_id`),
  KEY `idx_legal_lawyer_batch_lawyer_date` (`lawyer_id`,`paid_at`,`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `legal_lawyer_payment_allocations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `payment_batch_id` bigint unsigned NOT NULL,
  `legal_case_cost_id` bigint unsigned NOT NULL,
  `allocated_amount_toman` bigint NOT NULL,
  `reversal_of_allocation_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_legal_lawyer_batch_cost` (`payment_batch_id`,`legal_case_cost_id`),
  UNIQUE KEY `uq_legal_lawyer_allocation_reversal` (`reversal_of_allocation_id`),
  KEY `idx_legal_lawyer_allocation_cost` (`legal_case_cost_id`,`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `legal_lawyer_adjustments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `entry_uuid` varchar(64) NOT NULL,
  `lawyer_id` bigint unsigned NOT NULL,
  `entry_type` varchar(20) NOT NULL,
  `signed_amount_toman` bigint NOT NULL,
  `idempotency_key` char(64) NOT NULL,
  `request_fingerprint` char(64) NOT NULL,
  `effective_at` date NOT NULL,
  `description` text NOT NULL,
  `reversal_of_id` bigint unsigned DEFAULT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_legal_lawyer_adjustment_uuid` (`entry_uuid`),
  UNIQUE KEY `uq_legal_lawyer_adjustment_request` (`idempotency_key`),
  UNIQUE KEY `uq_legal_lawyer_adjustment_reversal` (`reversal_of_id`),
  KEY `idx_legal_lawyer_adjustment_lawyer_date` (`lawyer_id`,`effective_at`,`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `installment_change_requests` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `request_id` varchar(48) NOT NULL,
  `installment_id` bigint unsigned NOT NULL,
  `contract_id` bigint unsigned NOT NULL,
  `request_type` varchar(24) NOT NULL,
  `status` varchar(24) NOT NULL,
  `before_snapshot_json` longtext NOT NULL,
  `requested_snapshot_json` longtext NOT NULL,
  `dependency_snapshot_json` longtext DEFAULT NULL,
  `reason` text NOT NULL,
  `requested_by` bigint unsigned NOT NULL,
  `approved_by` bigint unsigned DEFAULT NULL,
  `affected_installment_ids_json` text DEFAULT NULL,
  `calculation_version` varchar(64) NOT NULL,
  `created_at` datetime NOT NULL,
  `applied_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_installment_change_request` (`request_id`),
  KEY `idx_installment_change_contract_status` (`contract_id`,`status`),
  KEY `idx_installment_change_installment` (`installment_id`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `installment_voids` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `installment_id` bigint unsigned NOT NULL,
  `contract_id` bigint unsigned NOT NULL,
  `previous_amount` bigint NOT NULL,
  `previous_due_date` date NOT NULL,
  `void_reason` text NOT NULL,
  `voided_by` bigint unsigned NOT NULL,
  `request_id` varchar(48) NOT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_installment_void_once` (`installment_id`),
  KEY `idx_installment_void_contract` (`contract_id`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `portal_banners` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `placement` varchar(40) NOT NULL DEFAULT 'customer_dashboard',
  `audience_role` varchar(30) NOT NULL DEFAULT 'customer',
  `title` varchar(190) NOT NULL,
  `body` varchar(500) DEFAULT NULL,
  `eyebrow` varchar(80) DEFAULT NULL,
  `desktop_image_path` varchar(255) DEFAULT NULL,
  `mobile_image_path` varchar(255) DEFAULT NULL,
  `image_alt` varchar(190) DEFAULT NULL,
  `cta_label` varchar(80) DEFAULT NULL,
  `link_type` varchar(20) NOT NULL DEFAULT 'none',
  `link_target` varchar(500) DEFAULT NULL,
  `open_in_new_tab` tinyint(1) NOT NULL DEFAULT 0,
  `tone` varchar(20) NOT NULL DEFAULT 'primary',
  `starts_at` datetime DEFAULT NULL,
  `ends_at` datetime DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` int NOT NULL DEFAULT 0,
  `created_by` bigint unsigned DEFAULT NULL,
  `updated_by` bigint unsigned DEFAULT NULL,
  `archived_by` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `archived_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_portal_banners_delivery` (`placement`,`audience_role`,`is_active`,`archived_at`,`sort_order`),
  KEY `idx_portal_banners_schedule` (`starts_at`,`ends_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO `portal_banners`
(`placement`, `audience_role`, `title`, `body`, `eyebrow`, `cta_label`, `link_type`, `link_target`, `tone`, `is_active`, `sort_order`)
SELECT 'customer_dashboard', 'customer', 'پرداخت اقساط، ساده و شفاف',
       'مانده، سررسید و مبلغ قابل پرداخت امروز را یکجا ببینید و با اطمینان پرداخت کنید.',
       'پروما پی همراه شما', 'مشاهده اقساط', 'internal', 'installments/panel', 'primary', 1, 10
WHERE NOT EXISTS (SELECT 1 FROM `portal_banners` WHERE `placement` = 'customer_dashboard' AND `archived_at` IS NULL);
INSERT IGNORE INTO `settings` (`setting_key`,`setting_value`,`is_secret`) VALUES
('legal_delay_value','30',0),('legal_delay_unit','day',0),('legal_overdue_count_threshold','1',0),('legal_overdue_amount_enabled','0',0),('legal_overdue_amount_threshold','0',0),('legal_eligibility_operator','delay_only',0),('legal_warning_before_days','0',0),('legal_allow_self_initiation','1',0);
INSERT IGNORE INTO `legal_policy_versions` (`policy_code`,`version_number`,`policy_json`,`is_active`,`created_at`) VALUES
('default',1,'{"delay_value":30,"delay_unit":"day","overdue_count_threshold":1,"overdue_amount_enabled":0,"overdue_amount_threshold":0,"eligibility_operator":"delay_only","warning_before_days":0,"allow_self_initiation":1,"legal_referred_at_mode":"persisted_referral_confirmation"}',1,NOW());



-- Customer activity points and tier medals (V4.0.2).
CREATE TABLE IF NOT EXISTS customer_point_rules (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    activity_key VARCHAR(80) NOT NULL,
    title VARCHAR(150) NOT NULL,
    description VARCHAR(255) NULL,
    source_type VARCHAR(20) NOT NULL DEFAULT 'system',
    points INT UNSIGNED NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    sort_order INT NOT NULL DEFAULT 0,
    created_by BIGINT UNSIGNED NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NULL,
    UNIQUE KEY uq_customer_point_rules_activity (activity_key),
    KEY idx_customer_point_rules_active (is_active, source_type, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS customer_point_rule_versions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    rule_id BIGINT UNSIGNED NOT NULL,
    activity_key VARCHAR(80) NOT NULL,
    activity_title VARCHAR(150) NOT NULL,
    description VARCHAR(255) NULL,
    source_type VARCHAR(20) NOT NULL,
    points INT UNSIGNED NOT NULL,
    is_active TINYINT(1) NOT NULL,
    recorded_by BIGINT UNSIGNED NULL,
    recorded_at DATETIME NOT NULL,
    KEY idx_point_rule_versions_rule (rule_id, id),
    CONSTRAINT fk_point_rule_versions_rule FOREIGN KEY (rule_id) REFERENCES customer_point_rules (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS customer_point_ledger (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    customer_id BIGINT UNSIGNED NOT NULL,
    rule_id BIGINT UNSIGNED NULL,
    rule_version_id BIGINT UNSIGNED NULL,
    activity_key VARCHAR(80) NOT NULL,
    activity_title VARCHAR(150) NOT NULL,
    points INT NOT NULL,
    source_type VARCHAR(20) NOT NULL DEFAULT 'system',
    note TEXT NULL,
    reference_type VARCHAR(40) NULL,
    reference_id BIGINT UNSIGNED NULL,
    idempotency_key VARCHAR(191) NOT NULL,
    awarded_by BIGINT UNSIGNED NULL,
    created_at DATETIME NOT NULL,
    UNIQUE KEY uq_customer_point_ledger_idempotency (idempotency_key),
    KEY idx_customer_point_ledger_customer_time (customer_id, created_at, id),
    KEY idx_customer_point_ledger_reference (reference_type, reference_id),
    KEY idx_customer_point_ledger_activity (activity_key, source_type),
    KEY idx_point_ledger_rule_version (rule_version_id),
    CONSTRAINT fk_point_ledger_rule_version FOREIGN KEY (rule_version_id) REFERENCES customer_point_rule_versions (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS customer_loyalty_tiers (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    slug VARCHAR(80) NOT NULL,
    title VARCHAR(100) NOT NULL,
    medal_title VARCHAR(150) NOT NULL,
    description VARCHAR(255) NULL,
    benefits VARCHAR(500) NULL,
    grace_days SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    min_points INT UNSIGNED NOT NULL,
    icon_key VARCHAR(50) NOT NULL DEFAULT 'award',
    color VARCHAR(20) NOT NULL DEFAULT '#d97706',
    sort_order INT NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_by BIGINT UNSIGNED NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NULL,
    UNIQUE KEY uq_customer_loyalty_tiers_slug (slug),
    KEY idx_customer_loyalty_tiers_threshold (is_active, min_points, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS customer_loyalty_tier_awards (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    customer_id BIGINT UNSIGNED NOT NULL,
    tier_id BIGINT UNSIGNED NOT NULL,
    tier_title VARCHAR(100) NOT NULL,
    medal_title VARCHAR(150) NOT NULL,
    description VARCHAR(255) NULL,
    icon_key VARCHAR(50) NOT NULL DEFAULT 'award',
    color VARCHAR(20) NOT NULL DEFAULT '#d97706',
    points_at_award INT UNSIGNED NOT NULL DEFAULT 0,
    awarded_at DATETIME NOT NULL,
    KEY idx_customer_loyalty_awards_customer (customer_id, awarded_at),
    UNIQUE KEY uq_customer_loyalty_awards_tier (customer_id, tier_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS customer_loyalty_tier_history (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    customer_id BIGINT UNSIGNED NOT NULL,
    from_tier_id BIGINT UNSIGNED NULL,
    from_tier_title VARCHAR(100) NULL,
    to_tier_id BIGINT UNSIGNED NULL,
    to_tier_title VARCHAR(100) NULL,
    points_at_change BIGINT UNSIGNED NOT NULL,
    event_type VARCHAR(16) NOT NULL,
    created_at DATETIME NOT NULL,
    KEY idx_loyalty_tier_history_customer (customer_id, id),
    CONSTRAINT fk_loyalty_tier_history_customer FOREIGN KEY (customer_id) REFERENCES users (id),
    CONSTRAINT fk_loyalty_tier_history_from FOREIGN KEY (from_tier_id) REFERENCES customer_loyalty_tiers (id),
    CONSTRAINT fk_loyalty_tier_history_to FOREIGN KEY (to_tier_id) REFERENCES customer_loyalty_tiers (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS customer_loyalty_tier_grace (
    customer_id BIGINT UNSIGNED PRIMARY KEY,
    tier_id BIGINT UNSIGNED NOT NULL,
    expires_at DATETIME NOT NULL,
    KEY idx_loyalty_tier_grace_expiry (expires_at, customer_id),
    CONSTRAINT fk_loyalty_tier_grace_customer FOREIGN KEY (customer_id) REFERENCES users (id),
    CONSTRAINT fk_loyalty_tier_grace_tier FOREIGN KEY (tier_id) REFERENCES customer_loyalty_tiers (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO customer_point_rules
    (activity_key, title, description, source_type, points, is_active, sort_order, created_at)
VALUES
    ('contract_created', 'ثبت قرارداد', 'برای ثبت قرارداد غیرلغوشده به مشتری امتیاز داده می‌شود.', 'system', 20, 1, 10, NOW()),
    ('payment_completed', 'پرداخت موفق', 'برای هر پرداخت موفق و تأییدشده، یک‌بار امتیاز داده می‌شود.', 'system', 5, 1, 20, NOW()),
    ('payment_on_time', 'تکمیل قسط به‌موقع', 'وقتی قسط به‌طور کامل تا تاریخ سررسید پرداخت شود.', 'system', 10, 1, 30, NOW()),
    ('payment_early', 'تکمیل زودهنگام قسط', 'وقتی قسط به‌طور کامل پیش از سررسید پرداخت شود.', 'system', 15, 1, 40, NOW()),
    ('contract_completed', 'تسویه کامل قرارداد', 'برای تکمیل موفق قرارداد، یک‌بار امتیاز داده می‌شود.', 'system', 50, 1, 50, NOW()),
    ('identity_verified', 'تأیید هویت', 'پس از تأیید هر دو مدرک هویتی مشتری.', 'system', 30, 1, 60, NOW()),
    ('installment_on_time_reward', 'پاداش خوش‌حسابی قسط', 'برای تسویهٔ کامل و معتبر قسط تا پایان روز سررسید.', 'system', 0, 0, 35, NOW());

INSERT INTO customer_point_rule_versions
    (rule_id, activity_key, activity_title, description, source_type, points, is_active, recorded_by, recorded_at)
SELECT r.id, r.activity_key, r.title, r.description, r.source_type, r.points, r.is_active, NULL, NOW()
FROM customer_point_rules r
WHERE NOT EXISTS (SELECT 1 FROM customer_point_rule_versions v WHERE v.rule_id = r.id)
ORDER BY r.id;

INSERT IGNORE INTO customer_loyalty_tiers
    (slug, title, medal_title, description, min_points, icon_key, color, sort_order, is_active, created_at)
VALUES
    ('bronze', 'برنزی', 'مدال برنز', 'شروع مسیر وفاداری و دریافت اولین مدال.', 100, 'award', '#b45309', 10, 1, NOW()),
    ('silver', 'نقره‌ای', 'مدال نقره', 'سطح مشتری نقره‌ای باشگاه وفاداری.', 300, 'star', '#64748b', 20, 1, NOW()),
    ('gold', 'طلایی', 'مدال طلا', 'سطح مشتری طلایی باشگاه وفاداری.', 700, 'award', '#ca8a04', 30, 1, NOW()),
    ('platinum', 'پلاتینی', 'مدال پلاتین', 'سطح مشتری پلاتینی باشگاه وفاداری.', 1500, 'shield', '#0f766e', 40, 1, NOW()),
    ('diamond', 'الماسی', 'مدال الماس', 'بالاترین سطح فعلی باشگاه وفاداری.', 3000, 'crown', '#6d28d9', 50, 1, NOW());

-- V6 additive tables are also present in the fresh-install schema.
CREATE TABLE IF NOT EXISTS `financial_ledger_events` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `event_uuid` char(36) NOT NULL,
  `contract_id` bigint unsigned NOT NULL,
  `customer_id` bigint unsigned NOT NULL,
  `event_type` varchar(40) NOT NULL,
  `source_type` varchar(50) NOT NULL,
  `source_id` bigint unsigned DEFAULT NULL,
  `idempotency_key` varchar(190) NOT NULL,
  `effective_at` datetime NOT NULL,
  `posted_by` bigint unsigned DEFAULT NULL,
  `description` varchar(500) DEFAULT NULL,
  `reverses_event_id` bigint unsigned DEFAULT NULL,
  `metadata_json` longtext DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_financial_ledger_event_uuid` (`event_uuid`),
  UNIQUE KEY `uq_financial_ledger_idempotency` (`idempotency_key`),
  KEY `idx_financial_ledger_contract` (`contract_id`,`id`),
  KEY `idx_financial_ledger_customer` (`customer_id`,`id`),
  KEY `idx_financial_ledger_source` (`source_type`,`source_id`),
  KEY `idx_financial_ledger_effective_at` (`effective_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `financial_ledger_lines` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `event_id` bigint unsigned NOT NULL,
  `component` varchar(32) NOT NULL,
  `delta_toman` bigint NOT NULL,
  `source_line_id` bigint unsigned DEFAULT NULL,
  `description` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_financial_ledger_line_event` (`event_id`,`id`),
  KEY `idx_financial_ledger_line_component` (`component`,`event_id`),
  KEY `idx_financial_ledger_source_line` (`source_line_id`),
  CONSTRAINT `fk_financial_ledger_line_event` FOREIGN KEY (`event_id`) REFERENCES `financial_ledger_events` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `system_announcements` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(190) NOT NULL,
  `body` text NOT NULL,
  `audience_roles_json` text NOT NULL,
  `local_url` varchar(255) DEFAULT NULL,
  `published_by` bigint unsigned NOT NULL,
  `published_at` datetime NOT NULL,
  `expires_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_system_announcements_published` (`published_at`,`id`),
  KEY `idx_system_announcements_expiry` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `system_announcement_recipients` (
  `announcement_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `read_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`announcement_id`,`user_id`),
  KEY `idx_announcement_recipient_user` (`user_id`,`is_read`,`announcement_id`),
  CONSTRAINT `fk_announcement_recipient_announcement` FOREIGN KEY (`announcement_id`) REFERENCES `system_announcements` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_announcement_recipient_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `web_push_subscriptions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `endpoint` text NOT NULL,
  `endpoint_hash` char(64) NOT NULL,
  `p256dh` varchar(120) NOT NULL,
  `auth_secret` varchar(120) NOT NULL,
  `user_agent` varchar(500) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `last_success_at` datetime DEFAULT NULL,
  `last_error_code` varchar(80) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_web_push_endpoint_hash` (`endpoint_hash`),
  KEY `idx_web_push_user_active` (`user_id`,`is_active`,`id`),
  CONSTRAINT `fk_web_push_subscription_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `web_push_deliveries` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `subscription_id` bigint unsigned NOT NULL,
  `event_key` varchar(190) NOT NULL,
  `status` varchar(16) NOT NULL DEFAULT 'pending',
  `http_status` smallint unsigned DEFAULT NULL,
  `attempts` smallint unsigned NOT NULL DEFAULT 0,
  `error_code` varchar(80) DEFAULT NULL,
  `delivered_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_web_push_delivery_event` (`subscription_id`,`event_key`),
  KEY `idx_web_push_delivery_status` (`status`,`updated_at`),
  CONSTRAINT `fk_web_push_delivery_subscription` FOREIGN KEY (`subscription_id`) REFERENCES `web_push_subscriptions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `collection_tasks` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `contract_id` bigint unsigned NOT NULL,
  `customer_id` bigint unsigned NOT NULL,
  `assigned_to` bigint unsigned DEFAULT NULL,
  `stage` varchar(40) NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'open',
  `due_at` datetime NOT NULL,
  `dedupe_key` varchar(190) NOT NULL,
  `created_at` datetime NOT NULL,
  `completed_at` datetime DEFAULT NULL,
  `completed_by` bigint unsigned DEFAULT NULL,
  `action_type` varchar(40) DEFAULT NULL,
  `priority` varchar(16) DEFAULT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `completion_result` varchar(40) DEFAULT NULL,
  `related_followup_id` bigint unsigned DEFAULT NULL,
  `completion_note` varchar(500) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_collection_task_dedupe` (`dedupe_key`),
  KEY `idx_collection_task_assigned` (`assigned_to`,`status`,`due_at`),
  KEY `idx_collection_task_contract` (`contract_id`,`status`,`id`),
  KEY `idx_collection_task_contract_due` (`contract_id`,`status`,`due_at`,`id`),
  KEY `idx_collection_task_related_followup` (`related_followup_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `customer_credit_profiles` (
  `customer_id` bigint unsigned NOT NULL,
  `score` smallint unsigned NOT NULL,
  `risk_level` varchar(16) NOT NULL,
  `metrics_json` longtext NOT NULL,
  `recommendation_json` longtext NOT NULL,
  `reasons_json` longtext NOT NULL,
  `rules_hash` char(64) NOT NULL,
  `calculated_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`customer_id`),
  KEY `idx_customer_credit_profiles_rank` (`risk_level`,`score`),
  KEY `idx_customer_credit_profiles_calculated` (`calculated_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Additive Phase 2 merchant, site, connection, credential, policy, and audit schema.
-- Existing contract, installment, payment, and ledger rows are not modified.
CREATE TABLE IF NOT EXISTS merchant_accounts (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  merchant_uuid CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  merchant_code VARCHAR(80) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  display_name VARCHAR(190) NOT NULL,
  legal_name VARCHAR(190) DEFAULT NULL,
  contact_email VARCHAR(190) DEFAULT NULL,
  contact_mobile VARCHAR(32) DEFAULT NULL,
  status ENUM('pending','active','suspended','disabled') NOT NULL DEFAULT 'pending',
  created_by BIGINT UNSIGNED DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_merchant_account_uuid (merchant_uuid),
  UNIQUE KEY uq_merchant_account_code (merchant_code),
  KEY idx_merchant_account_status (status,id),
  CONSTRAINT fk_merchant_account_creator FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS merchant_sites (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  merchant_id BIGINT UNSIGNED NOT NULL,
  site_uuid CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  site_code VARCHAR(80) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  display_name VARCHAR(190) NOT NULL,
  site_origin VARCHAR(270) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  verification_status ENUM('unverified','pending','verified','rejected') NOT NULL DEFAULT 'unverified',
  status ENUM('pending','active','suspended','disabled') NOT NULL DEFAULT 'pending',
  verified_at DATETIME DEFAULT NULL,
  created_by BIGINT UNSIGNED DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_merchant_site_uuid (site_uuid),
  UNIQUE KEY uq_merchant_site_code (merchant_id,site_code),
  UNIQUE KEY uq_merchant_site_origin (merchant_id,site_origin),
  UNIQUE KEY uq_merchant_site_id_owner (id,merchant_id),
  KEY idx_merchant_site_status (merchant_id,status,verification_status),
  CONSTRAINT fk_merchant_site_merchant FOREIGN KEY (merchant_id) REFERENCES merchant_accounts (id) ON DELETE RESTRICT,
  CONSTRAINT fk_merchant_site_creator FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS merchant_connections (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  merchant_id BIGINT UNSIGNED NOT NULL,
  site_id BIGINT UNSIGNED NOT NULL,
  connection_uuid CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  connection_code VARCHAR(80) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  display_name VARCHAR(190) NOT NULL,
  api_version VARCHAR(16) CHARACTER SET ascii COLLATE ascii_bin NOT NULL DEFAULT 'v1',
  status ENUM('inactive','active','suspended','revoked') NOT NULL DEFAULT 'inactive',
  emergency_disabled TINYINT(1) NOT NULL DEFAULT 0,
  emergency_disabled_at DATETIME DEFAULT NULL,
  emergency_disabled_by BIGINT UNSIGNED DEFAULT NULL,
  emergency_disable_reason VARCHAR(500) DEFAULT NULL,
  rate_limit_per_minute SMALLINT UNSIGNED NOT NULL DEFAULT 60,
  created_by BIGINT UNSIGNED DEFAULT NULL,
  activated_by BIGINT UNSIGNED DEFAULT NULL,
  activated_at DATETIME DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_merchant_connection_uuid (connection_uuid),
  UNIQUE KEY uq_merchant_connection_code (connection_code),
  UNIQUE KEY uq_merchant_connection_owner (id,merchant_id),
  UNIQUE KEY uq_merchant_connection_full_scope (id,merchant_id,site_id),
  KEY idx_merchant_connection_site_owner (site_id,merchant_id),
  KEY idx_merchant_connection_status (merchant_id,site_id,status,emergency_disabled),
  CONSTRAINT fk_merchant_connection_site_owner FOREIGN KEY (site_id,merchant_id) REFERENCES merchant_sites (id,merchant_id) ON DELETE RESTRICT,
  CONSTRAINT fk_merchant_connection_creator FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE SET NULL,
  CONSTRAINT fk_merchant_connection_activator FOREIGN KEY (activated_by) REFERENCES users (id) ON DELETE SET NULL,
  CONSTRAINT fk_merchant_connection_emergency_user FOREIGN KEY (emergency_disabled_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS merchant_memberships (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  merchant_id BIGINT UNSIGNED NOT NULL,
  user_id BIGINT UNSIGNED NOT NULL,
  membership_role ENUM('owner','admin','operator','finance','viewer') NOT NULL,
  status ENUM('invited','active','suspended') NOT NULL DEFAULT 'invited',
  granted_by BIGINT UNSIGNED DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_merchant_membership_user (merchant_id,user_id),
  KEY idx_merchant_membership_user_status (user_id,status,merchant_id),
  CONSTRAINT fk_merchant_membership_merchant FOREIGN KEY (merchant_id) REFERENCES merchant_accounts (id) ON DELETE RESTRICT,
  CONSTRAINT fk_merchant_membership_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE RESTRICT,
  CONSTRAINT fk_merchant_membership_grantor FOREIGN KEY (granted_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS merchant_api_credentials (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  connection_id BIGINT UNSIGNED NOT NULL,
  credential_uuid CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  token_prefix VARCHAR(16) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  token_hash BINARY(32) NOT NULL,
  environment ENUM('test','live') NOT NULL DEFAULT 'test',
  scopes_json LONGTEXT NOT NULL,
  status ENUM('active','revoked') NOT NULL DEFAULT 'active',
  issued_by BIGINT UNSIGNED DEFAULT NULL,
  issued_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  expires_at DATETIME DEFAULT NULL,
  revoked_by BIGINT UNSIGNED DEFAULT NULL,
  revoked_at DATETIME DEFAULT NULL,
  last_used_at DATETIME DEFAULT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_merchant_credential_uuid (credential_uuid),
  UNIQUE KEY uq_merchant_credential_hash (token_hash),
  KEY idx_merchant_credential_connection (connection_id,status,expires_at),
  CONSTRAINT fk_merchant_credential_connection FOREIGN KEY (connection_id) REFERENCES merchant_connections (id) ON DELETE RESTRICT,
  CONSTRAINT fk_merchant_credential_issuer FOREIGN KEY (issued_by) REFERENCES users (id) ON DELETE SET NULL,
  CONSTRAINT fk_merchant_credential_revoker FOREIGN KEY (revoked_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS merchant_policy_versions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  connection_id BIGINT UNSIGNED NOT NULL,
  policy_version_uuid CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  policy_type ENUM('financial','guarantee','commission','settlement') NOT NULL,
  version_no INT UNSIGNED NOT NULL,
  policy_json LONGTEXT NOT NULL,
  content_sha256 CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  status ENUM('draft','published','retired') NOT NULL DEFAULT 'draft',
  created_by BIGINT UNSIGNED DEFAULT NULL,
  published_by BIGINT UNSIGNED DEFAULT NULL,
  published_at DATETIME DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_merchant_policy_uuid (policy_version_uuid),
  UNIQUE KEY uq_merchant_policy_version (connection_id,policy_type,version_no),
  UNIQUE KEY uq_merchant_policy_head_fk (id,connection_id,policy_type),
  KEY idx_merchant_policy_status (connection_id,policy_type,status,version_no),
  CONSTRAINT fk_merchant_policy_connection FOREIGN KEY (connection_id) REFERENCES merchant_connections (id) ON DELETE RESTRICT,
  CONSTRAINT fk_merchant_policy_creator FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE SET NULL,
  CONSTRAINT fk_merchant_policy_publisher FOREIGN KEY (published_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS merchant_policy_heads (
  connection_id BIGINT UNSIGNED NOT NULL,
  policy_type ENUM('financial','guarantee','commission','settlement') NOT NULL,
  policy_version_id BIGINT UNSIGNED NOT NULL,
  selected_by BIGINT UNSIGNED DEFAULT NULL,
  selected_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (connection_id,policy_type),
  KEY idx_merchant_policy_head_version (policy_version_id),
  CONSTRAINT fk_merchant_policy_head_connection FOREIGN KEY (connection_id) REFERENCES merchant_connections (id) ON DELETE RESTRICT,
  CONSTRAINT fk_merchant_policy_head_version FOREIGN KEY (policy_version_id,connection_id,policy_type) REFERENCES merchant_policy_versions (id,connection_id,policy_type) ON DELETE RESTRICT,
  CONSTRAINT fk_merchant_policy_head_selector FOREIGN KEY (selected_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS merchant_audit_events (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  event_uuid CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  merchant_id BIGINT UNSIGNED NOT NULL,
  site_id BIGINT UNSIGNED DEFAULT NULL,
  connection_id BIGINT UNSIGNED DEFAULT NULL,
  actor_user_id BIGINT UNSIGNED DEFAULT NULL,
  event_type VARCHAR(80) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  subject_type VARCHAR(60) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  subject_uuid CHAR(36) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
  request_id VARCHAR(100) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
  metadata_json LONGTEXT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_merchant_audit_event_uuid (event_uuid),
  KEY idx_merchant_audit_timeline (merchant_id,created_at,id),
  KEY idx_merchant_audit_connection (connection_id,created_at,id),
  KEY idx_merchant_audit_subject (merchant_id,subject_type,subject_uuid),
  CONSTRAINT fk_merchant_audit_merchant FOREIGN KEY (merchant_id) REFERENCES merchant_accounts (id) ON DELETE RESTRICT,
  CONSTRAINT fk_merchant_audit_site FOREIGN KEY (site_id) REFERENCES merchant_sites (id) ON DELETE SET NULL,
  CONSTRAINT fk_merchant_audit_connection FOREIGN KEY (connection_id) REFERENCES merchant_connections (id) ON DELETE SET NULL,
  CONSTRAINT fk_merchant_audit_actor FOREIGN KEY (actor_user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- Additive WooCommerce guarantee policy, order-contract binding, and Sayadi audit records.
-- This schema does not rewrite contract_guarantees used by direct sales.
SET @add_merchant_connection_full_scope_key := (
  SELECT IF(COUNT(*) = 0,
    'ALTER TABLE merchant_connections ADD UNIQUE KEY uq_merchant_connection_full_scope (id,merchant_id,site_id)',
    'SELECT 1')
  FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'merchant_connections'
    AND INDEX_NAME = 'uq_merchant_connection_full_scope'
);
PREPARE merchant_connection_scope_stmt FROM @add_merchant_connection_full_scope_key;
EXECUTE merchant_connection_scope_stmt;
DEALLOCATE PREPARE merchant_connection_scope_stmt;

CREATE TABLE IF NOT EXISTS merchant_central_guarantee_policy_versions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  policy_uuid CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  version_no INT UNSIGNED NOT NULL,
  status ENUM('draft','published','retired') NOT NULL DEFAULT 'draft',
  enabled TINYINT(1) NOT NULL DEFAULT 0,
  minimum_multiplier_units INT UNSIGNED NOT NULL,
  maximum_multiplier_units INT UNSIGNED NOT NULL,
  default_multiplier_units INT UNSIGNED NOT NULL,
  beneficiary_legal_name VARCHAR(190) NOT NULL,
  beneficiary_identifier VARCHAR(20) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  legal_approval_reference VARCHAR(190) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  created_by BIGINT UNSIGNED DEFAULT NULL,
  published_by BIGINT UNSIGNED DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  published_at DATETIME DEFAULT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_merchant_central_guarantee_uuid (policy_uuid),
  UNIQUE KEY uq_merchant_central_guarantee_version (version_no),
  CONSTRAINT fk_merchant_central_guarantee_creator FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE SET NULL,
  CONSTRAINT fk_merchant_central_guarantee_publisher FOREIGN KEY (published_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS merchant_central_guarantee_policy_head (
  singleton_id TINYINT UNSIGNED NOT NULL,
  policy_version_id BIGINT UNSIGNED NOT NULL,
  selected_by BIGINT UNSIGNED DEFAULT NULL,
  selected_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (singleton_id),
  CONSTRAINT fk_merchant_central_guarantee_head_version FOREIGN KEY (policy_version_id) REFERENCES merchant_central_guarantee_policy_versions (id) ON DELETE RESTRICT,
  CONSTRAINT fk_merchant_central_guarantee_head_selector FOREIGN KEY (selected_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS merchant_central_guarantee_policy_events (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  policy_version_id BIGINT UNSIGNED NOT NULL,
  event_type VARCHAR(60) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  actor_user_id BIGINT UNSIGNED DEFAULT NULL,
  metadata_json LONGTEXT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_merchant_central_guarantee_events (policy_version_id,created_at,id),
  CONSTRAINT fk_merchant_central_guarantee_event_policy FOREIGN KEY (policy_version_id) REFERENCES merchant_central_guarantee_policy_versions (id) ON DELETE RESTRICT,
  CONSTRAINT fk_merchant_central_guarantee_event_actor FOREIGN KEY (actor_user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS merchant_contract_links (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  merchant_id BIGINT UNSIGNED NOT NULL,
  site_id BIGINT UNSIGNED NOT NULL,
  connection_id BIGINT UNSIGNED NOT NULL,
  contract_id BIGINT UNSIGNED NOT NULL,
  external_order_id VARCHAR(190) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  external_order_uuid CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  order_status ENUM('contracted','cancelled','refunded') NOT NULL DEFAULT 'contracted',
  created_by BIGINT UNSIGNED DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_merchant_contract_link_contract (contract_id),
  UNIQUE KEY uq_merchant_contract_link_order_id (connection_id,external_order_id),
  UNIQUE KEY uq_merchant_contract_link_order_uuid (connection_id,external_order_uuid),
  UNIQUE KEY uq_merchant_contract_link_scope (id,merchant_id,site_id,connection_id,contract_id),
  KEY idx_merchant_contract_link_scope (merchant_id,site_id,connection_id,order_status,id),
  CONSTRAINT fk_merchant_contract_link_connection FOREIGN KEY (connection_id,merchant_id,site_id) REFERENCES merchant_connections (id,merchant_id,site_id) ON DELETE RESTRICT,
  CONSTRAINT fk_merchant_contract_link_site FOREIGN KEY (site_id,merchant_id) REFERENCES merchant_sites (id,merchant_id) ON DELETE RESTRICT,
  CONSTRAINT fk_merchant_contract_link_contract FOREIGN KEY (contract_id) REFERENCES contracts (id) ON DELETE RESTRICT,
  CONSTRAINT fk_merchant_contract_link_creator FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS merchant_cheque_guarantees (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  guarantee_uuid CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  merchant_id BIGINT UNSIGNED NOT NULL,
  site_id BIGINT UNSIGNED NOT NULL,
  connection_id BIGINT UNSIGNED NOT NULL,
  contract_link_id BIGINT UNSIGNED NOT NULL,
  contract_id BIGINT UNSIGNED NOT NULL,
  customer_id BIGINT UNSIGNED NOT NULL,
  policy_version_id BIGINT UNSIGNED NOT NULL,
  policy_type ENUM('financial','guarantee','commission','settlement') NOT NULL DEFAULT 'guarantee',
  central_policy_version_id BIGINT UNSIGNED NOT NULL,
  guarantee_type VARCHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL DEFAULT 'sayadi_cheque',
  required_cheque_count TINYINT UNSIGNED NOT NULL DEFAULT 1,
  cheque_number CHAR(16) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
  bank_name VARCHAR(100) DEFAULT NULL,
  guarantee_base VARCHAR(40) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  scheduled_installments_toman BIGINT UNSIGNED NOT NULL,
  multiplier_units INT UNSIGNED NOT NULL,
  multiplier_scale INT UNSIGNED NOT NULL DEFAULT 10000,
  cheque_amount_rial BIGINT UNSIGNED NOT NULL,
  first_installment_due_date DATE NOT NULL,
  cheque_due_date DATE NOT NULL,
  beneficiary_legal_name VARCHAR(190) NOT NULL,
  beneficiary_identifier VARCHAR(20) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  sayad_status ENUM('pending','registered','confirmed','rejected') NOT NULL DEFAULT 'pending',
  physical_status ENUM('pending','received','returned','released','legal_followup') NOT NULL DEFAULT 'pending',
  registration_method ENUM('authorized_provider','manual_documented') DEFAULT NULL,
  registration_reference VARCHAR(190) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
  registration_evidence_sha256 CHAR(64) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
  registered_at DATETIME DEFAULT NULL,
  confirmation_method ENUM('authorized_provider','manual_documented') DEFAULT NULL,
  confirmation_reference VARCHAR(190) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
  confirmation_evidence_sha256 CHAR(64) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
  confirmed_by BIGINT UNSIGNED DEFAULT NULL,
  confirmed_at DATETIME DEFAULT NULL,
  created_by BIGINT UNSIGNED DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_merchant_cheque_guarantee_uuid (guarantee_uuid),
  UNIQUE KEY uq_merchant_cheque_guarantee_contract_link (contract_link_id),
  UNIQUE KEY uq_merchant_cheque_guarantee_id_scope (id,merchant_id,site_id,connection_id),
  KEY idx_merchant_cheque_guarantee_tenant (merchant_id,site_id,connection_id,sayad_status,physical_status),
  CONSTRAINT fk_merchant_cheque_guarantee_link FOREIGN KEY (contract_link_id,merchant_id,site_id,connection_id,contract_id) REFERENCES merchant_contract_links (id,merchant_id,site_id,connection_id,contract_id) ON DELETE RESTRICT,
  CONSTRAINT fk_merchant_cheque_guarantee_policy FOREIGN KEY (policy_version_id,connection_id,policy_type) REFERENCES merchant_policy_versions (id,connection_id,policy_type) ON DELETE RESTRICT,
  CONSTRAINT fk_merchant_cheque_guarantee_central_policy FOREIGN KEY (central_policy_version_id) REFERENCES merchant_central_guarantee_policy_versions (id) ON DELETE RESTRICT,
  CONSTRAINT fk_merchant_cheque_guarantee_customer FOREIGN KEY (customer_id) REFERENCES users (id) ON DELETE RESTRICT,
  CONSTRAINT fk_merchant_cheque_guarantee_confirmer FOREIGN KEY (confirmed_by) REFERENCES users (id) ON DELETE SET NULL,
  CONSTRAINT fk_merchant_cheque_guarantee_creator FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS merchant_cheque_guarantee_events (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  guarantee_id BIGINT UNSIGNED NOT NULL,
  merchant_id BIGINT UNSIGNED NOT NULL,
  site_id BIGINT UNSIGNED NOT NULL,
  connection_id BIGINT UNSIGNED NOT NULL,
  event_type VARCHAR(60) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  actor_user_id BIGINT UNSIGNED DEFAULT NULL,
  verification_method ENUM('authorized_provider','manual_documented') DEFAULT NULL,
  evidence_reference VARCHAR(190) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
  evidence_sha256 CHAR(64) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
  metadata_json LONGTEXT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_merchant_cheque_guarantee_events (guarantee_id,created_at,id),
  KEY idx_merchant_cheque_guarantee_event_scope (merchant_id,site_id,connection_id,created_at,id),
  CONSTRAINT fk_merchant_cheque_guarantee_event_owner FOREIGN KEY (guarantee_id,merchant_id,site_id,connection_id) REFERENCES merchant_cheque_guarantees (id,merchant_id,site_id,connection_id) ON DELETE RESTRICT,
  CONSTRAINT fk_merchant_cheque_guarantee_event_actor FOREIGN KEY (actor_user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Phase 4 merchant settlement, liquidity, commission, reward, and reconciliation schema.
-- Additive Phase 4 settlement, liquidity, commission, reward, and reconciliation ledgers.
-- Every amount is Toman. Customer installment interest is intentionally excluded from merchant receivables.
CREATE TABLE IF NOT EXISTS merchant_financial_control_locks (
  guard_code VARCHAR(60) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  guard_version BIGINT UNSIGNED NOT NULL DEFAULT 0,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (guard_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO merchant_financial_control_locks (guard_code) VALUES ('platform_exposure');

CREATE TABLE IF NOT EXISTS merchant_liquidity_accounts (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  account_uuid CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  owner_type ENUM('platform','merchant','third_party_funder') NOT NULL,
  merchant_id BIGINT UNSIGNED DEFAULT NULL,
  site_id BIGINT UNSIGNED DEFAULT NULL,
  connection_id BIGINT UNSIGNED DEFAULT NULL,
  account_code VARCHAR(80) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  display_name VARCHAR(190) NOT NULL,
  bank_account_reference VARCHAR(190) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
  verification_reference VARCHAR(190) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
  verification_evidence_sha256 CHAR(64) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
  verified_by BIGINT UNSIGNED DEFAULT NULL,
  verified_at DATETIME DEFAULT NULL,
  currency_unit ENUM('toman') NOT NULL DEFAULT 'toman',
  status ENUM('pending','active','suspended','closed') NOT NULL DEFAULT 'pending',
  cash_balance_toman BIGINT UNSIGNED NOT NULL DEFAULT 0,
  available_balance_toman BIGINT UNSIGNED NOT NULL DEFAULT 0,
  reserved_balance_toman BIGINT UNSIGNED NOT NULL DEFAULT 0,
  created_by BIGINT UNSIGNED DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_merchant_liquidity_account_uuid (account_uuid),
  UNIQUE KEY uq_merchant_liquidity_account_code (account_code),
  UNIQUE KEY uq_merchant_liquidity_account_scope (id,merchant_id,site_id,connection_id),
  KEY idx_merchant_liquidity_owner_status (owner_type,merchant_id,status,id),
  CONSTRAINT fk_merchant_liquidity_account_merchant FOREIGN KEY (merchant_id) REFERENCES merchant_accounts (id) ON DELETE RESTRICT,
  CONSTRAINT fk_merchant_liquidity_account_site FOREIGN KEY (site_id,merchant_id) REFERENCES merchant_sites (id,merchant_id) ON DELETE RESTRICT,
  CONSTRAINT fk_merchant_liquidity_account_connection FOREIGN KEY (connection_id,merchant_id,site_id) REFERENCES merchant_connections (id,merchant_id,site_id) ON DELETE RESTRICT,
  CONSTRAINT fk_merchant_liquidity_account_creator FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE SET NULL,
  CONSTRAINT fk_merchant_liquidity_account_verifier FOREIGN KEY (verified_by) REFERENCES users (id) ON DELETE RESTRICT,
  CONSTRAINT chk_merchant_liquidity_account_owner CHECK (
    (owner_type = 'platform' AND merchant_id IS NULL AND site_id IS NULL AND connection_id IS NULL)
    OR (owner_type IN ('merchant','third_party_funder') AND merchant_id IS NOT NULL
        AND (connection_id IS NULL OR site_id IS NOT NULL))
  ),
  CONSTRAINT chk_merchant_liquidity_account_balances CHECK (
    cash_balance_toman = available_balance_toman + reserved_balance_toman
  ),
  CONSTRAINT chk_merchant_liquidity_account_verification CHECK (
    status <> 'active' OR (verification_reference IS NOT NULL
      AND verification_evidence_sha256 IS NOT NULL AND verified_by IS NOT NULL AND verified_at IS NOT NULL)
  )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS merchant_settlement_obligations (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  obligation_uuid CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  merchant_id BIGINT UNSIGNED NOT NULL,
  site_id BIGINT UNSIGNED NOT NULL,
  connection_id BIGINT UNSIGNED NOT NULL,
  contract_link_id BIGINT UNSIGNED NOT NULL,
  contract_id BIGINT UNSIGNED NOT NULL,
  settlement_policy_version_id BIGINT UNSIGNED NOT NULL,
  policy_type ENUM('financial','guarantee','commission','settlement') NOT NULL DEFAULT 'settlement',
  funding_account_id BIGINT UNSIGNED DEFAULT NULL,
  external_order_id VARCHAR(190) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  currency_unit ENUM('toman') NOT NULL DEFAULT 'toman',
  cash_product_price_toman BIGINT UNSIGNED NOT NULL,
  claimed_down_payment_toman BIGINT UNSIGNED NOT NULL DEFAULT 0,
  verified_down_payment_toman BIGINT UNSIGNED NOT NULL DEFAULT 0,
  gross_receivable_toman BIGINT UNSIGNED NOT NULL DEFAULT 0,
  contractual_deductions_toman BIGINT UNSIGNED NOT NULL DEFAULT 0,
  approved_adjustments_toman BIGINT NOT NULL DEFAULT 0,
  net_settlement_toman BIGINT UNSIGNED NOT NULL DEFAULT 0,
  cash_price_evidence_reference VARCHAR(190) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  cash_price_evidence_sha256 CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  down_payment_status ENUM('pending','verified','rejected') NOT NULL DEFAULT 'pending',
  down_payment_evidence_reference VARCHAR(190) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
  down_payment_evidence_sha256 CHAR(64) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
  down_payment_verified_by BIGINT UNSIGNED DEFAULT NULL,
  down_payment_verified_at DATETIME DEFAULT NULL,
  legal_contract_reference VARCHAR(190) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
  legal_approval_reference VARCHAR(190) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
  receivable_ownership_model ENUM('merchant','platform','third_party_funder','unapproved') NOT NULL DEFAULT 'unapproved',
  contract_approval_reference VARCHAR(190) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
  contract_approved_by BIGINT UNSIGNED DEFAULT NULL,
  contract_approved_at DATETIME DEFAULT NULL,
  documents_evidence_reference VARCHAR(190) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
  documents_evidence_sha256 CHAR(64) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
  documents_verified_by BIGINT UNSIGNED DEFAULT NULL,
  documents_verified_at DATETIME DEFAULT NULL,
  delivery_evidence_reference VARCHAR(190) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
  delivery_evidence_sha256 CHAR(64) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
  delivery_verified_by BIGINT UNSIGNED DEFAULT NULL,
  delivery_verified_at DATETIME DEFAULT NULL,
  risk_review_status ENUM('pending','passed','rejected') NOT NULL DEFAULT 'pending',
  risk_review_reference VARCHAR(190) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
  risk_review_snapshot_json LONGTEXT DEFAULT NULL,
  risk_reviewed_by BIGINT UNSIGNED DEFAULT NULL,
  risk_reviewed_at DATETIME DEFAULT NULL,
  hold_status ENUM('none','dispute','compliance','risk') NOT NULL DEFAULT 'none',
  hold_reason VARCHAR(500) DEFAULT NULL,
  hold_set_by BIGINT UNSIGNED DEFAULT NULL,
  hold_set_at DATETIME DEFAULT NULL,
  settlement_due_date DATE DEFAULT NULL,
  status ENUM('pending','eligible','scheduled','processing','paid','failed','suspended','reversed') NOT NULL DEFAULT 'pending',
  created_by BIGINT UNSIGNED DEFAULT NULL,
  eligible_at DATETIME DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_merchant_settlement_obligation_uuid (obligation_uuid),
  UNIQUE KEY uq_merchant_settlement_obligation_link (contract_link_id),
  UNIQUE KEY uq_merchant_settlement_obligation_scope (id,merchant_id,site_id,connection_id),
  KEY idx_merchant_settlement_obligation_queue (merchant_id,site_id,connection_id,status,settlement_due_date,id),
  KEY idx_merchant_settlement_obligation_contract (contract_id,status,id),
  CONSTRAINT fk_merchant_settlement_obligation_link FOREIGN KEY (contract_link_id,merchant_id,site_id,connection_id,contract_id) REFERENCES merchant_contract_links (id,merchant_id,site_id,connection_id,contract_id) ON DELETE RESTRICT,
  CONSTRAINT fk_merchant_settlement_obligation_policy FOREIGN KEY (settlement_policy_version_id,connection_id,policy_type) REFERENCES merchant_policy_versions (id,connection_id,policy_type) ON DELETE RESTRICT,
  CONSTRAINT fk_merchant_settlement_obligation_funding FOREIGN KEY (funding_account_id) REFERENCES merchant_liquidity_accounts (id) ON DELETE RESTRICT,
  CONSTRAINT fk_merchant_settlement_obligation_down_payment_reviewer FOREIGN KEY (down_payment_verified_by) REFERENCES users (id) ON DELETE SET NULL,
  CONSTRAINT fk_merchant_settlement_obligation_contract_reviewer FOREIGN KEY (contract_approved_by) REFERENCES users (id) ON DELETE SET NULL,
  CONSTRAINT fk_merchant_settlement_obligation_documents_reviewer FOREIGN KEY (documents_verified_by) REFERENCES users (id) ON DELETE SET NULL,
  CONSTRAINT fk_merchant_settlement_obligation_delivery_reviewer FOREIGN KEY (delivery_verified_by) REFERENCES users (id) ON DELETE SET NULL,
  CONSTRAINT fk_merchant_settlement_obligation_risk_reviewer FOREIGN KEY (risk_reviewed_by) REFERENCES users (id) ON DELETE SET NULL,
  CONSTRAINT fk_merchant_settlement_obligation_hold_actor FOREIGN KEY (hold_set_by) REFERENCES users (id) ON DELETE SET NULL,
  CONSTRAINT fk_merchant_settlement_obligation_creator FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE SET NULL,
  CONSTRAINT chk_merchant_settlement_obligation_amounts CHECK (
    verified_down_payment_toman <= cash_product_price_toman
    AND contractual_deductions_toman <= gross_receivable_toman
    AND CAST(net_settlement_toman AS DECIMAL(20,0)) =
        CAST(gross_receivable_toman AS DECIMAL(20,0))
        - CAST(contractual_deductions_toman AS DECIMAL(20,0))
        + CAST(approved_adjustments_toman AS DECIMAL(20,0))
  )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS merchant_settlement_adjustments (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  adjustment_uuid CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  obligation_id BIGINT UNSIGNED NOT NULL,
  merchant_id BIGINT UNSIGNED NOT NULL,
  site_id BIGINT UNSIGNED NOT NULL,
  connection_id BIGINT UNSIGNED NOT NULL,
  adjustment_kind ENUM('contractual_deduction','approved_credit','approved_debit') NOT NULL,
  deduction_code VARCHAR(60) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
  amount_toman BIGINT UNSIGNED NOT NULL,
  legal_contract_reference VARCHAR(190) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  evidence_reference VARCHAR(190) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  evidence_sha256 CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  status ENUM('pending','approved','rejected','reversed') NOT NULL DEFAULT 'pending',
  requested_by BIGINT UNSIGNED DEFAULT NULL,
  reviewed_by BIGINT UNSIGNED DEFAULT NULL,
  reviewed_at DATETIME DEFAULT NULL,
  reversal_of_adjustment_id BIGINT UNSIGNED DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_merchant_settlement_adjustment_uuid (adjustment_uuid),
  UNIQUE KEY uq_merchant_settlement_adjustment_reversal (reversal_of_adjustment_id),
  UNIQUE KEY uq_merchant_settlement_adjustment_scope (id,merchant_id,site_id,connection_id),
  KEY idx_merchant_settlement_adjustments (obligation_id,status,created_at,id),
  CONSTRAINT fk_merchant_settlement_adjustment_obligation FOREIGN KEY (obligation_id,merchant_id,site_id,connection_id) REFERENCES merchant_settlement_obligations (id,merchant_id,site_id,connection_id) ON DELETE RESTRICT,
  CONSTRAINT fk_merchant_settlement_adjustment_requester FOREIGN KEY (requested_by) REFERENCES users (id) ON DELETE SET NULL,
  CONSTRAINT fk_merchant_settlement_adjustment_reviewer FOREIGN KEY (reviewed_by) REFERENCES users (id) ON DELETE SET NULL,
  CONSTRAINT fk_merchant_settlement_adjustment_reversal FOREIGN KEY (reversal_of_adjustment_id,merchant_id,site_id,connection_id) REFERENCES merchant_settlement_adjustments (id,merchant_id,site_id,connection_id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS merchant_settlement_batches (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  batch_uuid CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  merchant_id BIGINT UNSIGNED NOT NULL,
  site_id BIGINT UNSIGNED NOT NULL,
  connection_id BIGINT UNSIGNED NOT NULL,
  settlement_policy_version_id BIGINT UNSIGNED NOT NULL,
  policy_type ENUM('financial','guarantee','commission','settlement') NOT NULL DEFAULT 'settlement',
  liquidity_account_id BIGINT UNSIGNED NOT NULL,
  scheduled_for DATE NOT NULL,
  currency_unit ENUM('toman') NOT NULL DEFAULT 'toman',
  line_count INT UNSIGNED NOT NULL DEFAULT 0,
  gross_receivable_toman BIGINT UNSIGNED NOT NULL DEFAULT 0,
  contractual_deductions_toman BIGINT UNSIGNED NOT NULL DEFAULT 0,
  approved_adjustments_toman BIGINT NOT NULL DEFAULT 0,
  net_settlement_toman BIGINT UNSIGNED NOT NULL DEFAULT 0,
  status ENUM('pending','eligible','scheduled','processing','paid','failed','suspended','reversed') NOT NULL DEFAULT 'pending',
  accounting_status ENUM('unposted','posted','reconciled','discrepancy') NOT NULL DEFAULT 'unposted',
  bank_reference VARCHAR(190) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
  bank_evidence_sha256 CHAR(64) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
  paid_at DATETIME DEFAULT NULL,
  approved_by BIGINT UNSIGNED DEFAULT NULL,
  approved_at DATETIME DEFAULT NULL,
  created_by BIGINT UNSIGNED DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_merchant_settlement_batch_uuid (batch_uuid),
  UNIQUE KEY uq_merchant_settlement_batch_date (merchant_id,site_id,connection_id,settlement_policy_version_id,scheduled_for),
  UNIQUE KEY uq_merchant_settlement_batch_scope (id,merchant_id,site_id,connection_id),
  KEY idx_merchant_settlement_batch_queue (merchant_id,site_id,connection_id,status,scheduled_for,id),
  KEY idx_merchant_settlement_batch_bank_ref (liquidity_account_id,bank_reference),
  CONSTRAINT fk_merchant_settlement_batch_connection FOREIGN KEY (connection_id,merchant_id,site_id) REFERENCES merchant_connections (id,merchant_id,site_id) ON DELETE RESTRICT,
  CONSTRAINT fk_merchant_settlement_batch_policy FOREIGN KEY (settlement_policy_version_id,connection_id,policy_type) REFERENCES merchant_policy_versions (id,connection_id,policy_type) ON DELETE RESTRICT,
  CONSTRAINT fk_merchant_settlement_batch_funding FOREIGN KEY (liquidity_account_id) REFERENCES merchant_liquidity_accounts (id) ON DELETE RESTRICT,
  CONSTRAINT fk_merchant_settlement_batch_approver FOREIGN KEY (approved_by) REFERENCES users (id) ON DELETE SET NULL,
  CONSTRAINT fk_merchant_settlement_batch_creator FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS merchant_settlement_lines (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  batch_id BIGINT UNSIGNED NOT NULL,
  obligation_id BIGINT UNSIGNED NOT NULL,
  merchant_id BIGINT UNSIGNED NOT NULL,
  site_id BIGINT UNSIGNED NOT NULL,
  connection_id BIGINT UNSIGNED NOT NULL,
  contract_link_id BIGINT UNSIGNED NOT NULL,
  contract_id BIGINT UNSIGNED NOT NULL,
  external_order_id VARCHAR(190) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  gross_receivable_toman BIGINT UNSIGNED NOT NULL,
  contractual_deductions_toman BIGINT UNSIGNED NOT NULL,
  approved_adjustments_toman BIGINT NOT NULL,
  net_settlement_toman BIGINT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_merchant_settlement_line_obligation (obligation_id),
  UNIQUE KEY uq_merchant_settlement_line_batch_obligation (batch_id,obligation_id),
  KEY idx_merchant_settlement_line_scope (merchant_id,site_id,connection_id,batch_id,id),
  CONSTRAINT fk_merchant_settlement_line_batch FOREIGN KEY (batch_id,merchant_id,site_id,connection_id) REFERENCES merchant_settlement_batches (id,merchant_id,site_id,connection_id) ON DELETE RESTRICT,
  CONSTRAINT fk_merchant_settlement_line_obligation FOREIGN KEY (obligation_id,merchant_id,site_id,connection_id) REFERENCES merchant_settlement_obligations (id,merchant_id,site_id,connection_id) ON DELETE RESTRICT,
  CONSTRAINT fk_merchant_settlement_line_link FOREIGN KEY (contract_link_id,merchant_id,site_id,connection_id,contract_id) REFERENCES merchant_contract_links (id,merchant_id,site_id,connection_id,contract_id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS merchant_settlement_events (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  event_uuid CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  batch_id BIGINT UNSIGNED NOT NULL,
  merchant_id BIGINT UNSIGNED NOT NULL,
  site_id BIGINT UNSIGNED NOT NULL,
  connection_id BIGINT UNSIGNED NOT NULL,
  event_type VARCHAR(80) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  actor_user_id BIGINT UNSIGNED DEFAULT NULL,
  idempotency_key VARCHAR(190) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
  metadata_json LONGTEXT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_merchant_settlement_event_uuid (event_uuid),
  UNIQUE KEY uq_merchant_settlement_event_idempotency (connection_id,idempotency_key),
  KEY idx_merchant_settlement_events (batch_id,created_at,id),
  CONSTRAINT fk_merchant_settlement_event_batch FOREIGN KEY (batch_id,merchant_id,site_id,connection_id) REFERENCES merchant_settlement_batches (id,merchant_id,site_id,connection_id) ON DELETE RESTRICT,
  CONSTRAINT fk_merchant_settlement_event_actor FOREIGN KEY (actor_user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS merchant_liquidity_events (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  event_uuid CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  account_id BIGINT UNSIGNED NOT NULL,
  event_type ENUM('funding_verified','settlement_reserved','settlement_reservation_released','settlement_paid','bank_adjustment') NOT NULL,
  source_event_key VARCHAR(190) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  external_reference VARCHAR(190) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  evidence_reference VARCHAR(190) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  evidence_sha256 CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  cash_delta_toman BIGINT NOT NULL,
  available_delta_toman BIGINT NOT NULL,
  reserved_delta_toman BIGINT NOT NULL,
  cash_balance_after_toman BIGINT UNSIGNED NOT NULL,
  available_balance_after_toman BIGINT UNSIGNED NOT NULL,
  reserved_balance_after_toman BIGINT UNSIGNED NOT NULL,
  actor_user_id BIGINT UNSIGNED DEFAULT NULL,
  verified_by BIGINT UNSIGNED NOT NULL,
  verified_at DATETIME NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_merchant_liquidity_event_uuid (event_uuid),
  UNIQUE KEY uq_merchant_liquidity_event_idempotency (account_id,source_event_key),
  UNIQUE KEY uq_merchant_liquidity_event_bank_reference (account_id,external_reference,event_type),
  KEY idx_merchant_liquidity_event_account (account_id,created_at,id),
  CONSTRAINT fk_merchant_liquidity_event_account FOREIGN KEY (account_id) REFERENCES merchant_liquidity_accounts (id) ON DELETE RESTRICT,
  CONSTRAINT fk_merchant_liquidity_event_actor FOREIGN KEY (actor_user_id) REFERENCES users (id) ON DELETE SET NULL,
  CONSTRAINT fk_merchant_liquidity_event_verifier FOREIGN KEY (verified_by) REFERENCES users (id) ON DELETE RESTRICT,
  CONSTRAINT chk_merchant_liquidity_event_balance CHECK (
    cash_balance_after_toman = available_balance_after_toman + reserved_balance_after_toman
  )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS merchant_commission_entries (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  entry_uuid CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  merchant_id BIGINT UNSIGNED NOT NULL,
  site_id BIGINT UNSIGNED NOT NULL,
  connection_id BIGINT UNSIGNED NOT NULL,
  policy_version_id BIGINT UNSIGNED NOT NULL,
  policy_type ENUM('financial','guarantee','commission','settlement') NOT NULL DEFAULT 'commission',
  contract_link_id BIGINT UNSIGNED NOT NULL,
  contract_id BIGINT UNSIGNED NOT NULL,
  rule_code VARCHAR(60) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  commission_type ENUM('fixed_per_sale','cash_price_percent','financed_principal_percent','installments_collected_percent','tiered_cash_volume_percent') NOT NULL,
  payer_type ENUM('platform','merchant') NOT NULL,
  recipient_user_id BIGINT UNSIGNED DEFAULT NULL,
  recipient_merchant_id BIGINT UNSIGNED DEFAULT NULL,
  source_type ENUM('contract_activated','settlement_paid','installment_collected','manual') NOT NULL,
  source_event_uuid CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  source_reference VARCHAR(190) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  source_amount_toman BIGINT UNSIGNED NOT NULL DEFAULT 0,
  calculation_snapshot_json LONGTEXT NOT NULL,
  payable_rule ENUM('on_recognition','after_refund_window','manual_approval') NOT NULL,
  refund_window_days SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  cash_volume_window CHAR(7) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
  amount_toman BIGINT UNSIGNED NOT NULL,
  currency_unit ENUM('toman') NOT NULL DEFAULT 'toman',
  reversal_policy ENUM('proportional','full_refund_only','manual_approval') NOT NULL,
  status ENUM('pending','approved','payable','paid','reversed','cancelled') NOT NULL DEFAULT 'pending',
  recognized_at DATETIME DEFAULT NULL,
  payable_at DATETIME DEFAULT NULL,
  reverses_entry_id BIGINT UNSIGNED DEFAULT NULL,
  created_by BIGINT UNSIGNED DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_merchant_commission_entry_uuid (entry_uuid),
  UNIQUE KEY uq_merchant_commission_source_rule (connection_id,rule_code,source_event_uuid),
  UNIQUE KEY uq_merchant_commission_reference_rule (connection_id,rule_code,source_reference),
  UNIQUE KEY uq_merchant_commission_entry_scope (id,merchant_id,site_id,connection_id),
  KEY idx_merchant_commission_payable (merchant_id,status,payable_at,id),
  KEY idx_merchant_commission_volume (connection_id,rule_code,cash_volume_window,status,id),
  CONSTRAINT fk_merchant_commission_connection FOREIGN KEY (connection_id,merchant_id,site_id) REFERENCES merchant_connections (id,merchant_id,site_id) ON DELETE RESTRICT,
  CONSTRAINT fk_merchant_commission_policy FOREIGN KEY (policy_version_id,connection_id,policy_type) REFERENCES merchant_policy_versions (id,connection_id,policy_type) ON DELETE RESTRICT,
  CONSTRAINT fk_merchant_commission_contract_link FOREIGN KEY (contract_link_id,merchant_id,site_id,connection_id,contract_id) REFERENCES merchant_contract_links (id,merchant_id,site_id,connection_id,contract_id) ON DELETE RESTRICT,
  CONSTRAINT fk_merchant_commission_recipient_user FOREIGN KEY (recipient_user_id) REFERENCES users (id) ON DELETE RESTRICT,
  CONSTRAINT fk_merchant_commission_recipient_merchant FOREIGN KEY (recipient_merchant_id) REFERENCES merchant_accounts (id) ON DELETE RESTRICT,
  CONSTRAINT fk_merchant_commission_reversal FOREIGN KEY (reverses_entry_id,merchant_id,site_id,connection_id) REFERENCES merchant_commission_entries (id,merchant_id,site_id,connection_id) ON DELETE RESTRICT,
  CONSTRAINT fk_merchant_commission_creator FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE SET NULL,
  CONSTRAINT chk_merchant_commission_recipient CHECK (
    (recipient_user_id IS NOT NULL AND recipient_merchant_id IS NULL)
    OR (recipient_user_id IS NULL AND recipient_merchant_id = merchant_id)
  )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS merchant_reward_entries (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  entry_uuid CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  merchant_id BIGINT UNSIGNED NOT NULL,
  site_id BIGINT UNSIGNED NOT NULL,
  connection_id BIGINT UNSIGNED NOT NULL,
  policy_version_id BIGINT UNSIGNED NOT NULL,
  policy_type ENUM('financial','guarantee','commission','settlement') NOT NULL DEFAULT 'commission',
  contract_link_id BIGINT UNSIGNED NOT NULL,
  contract_id BIGINT UNSIGNED NOT NULL,
  rule_code VARCHAR(60) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  reward_type ENUM('fixed_per_referral','cash_price_percent','tiered_cash_volume_percent') NOT NULL,
  payer_type ENUM('platform','merchant') NOT NULL,
  recipient_user_id BIGINT UNSIGNED DEFAULT NULL,
  recipient_merchant_id BIGINT UNSIGNED DEFAULT NULL,
  source_type ENUM('contract_activated','settlement_paid','installment_collected','manual') NOT NULL,
  source_event_uuid CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  source_reference VARCHAR(190) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  source_amount_toman BIGINT UNSIGNED NOT NULL DEFAULT 0,
  calculation_snapshot_json LONGTEXT NOT NULL,
  payable_rule ENUM('on_recognition','after_refund_window','manual_approval') NOT NULL,
  refund_window_days SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  amount_toman BIGINT UNSIGNED NOT NULL,
  currency_unit ENUM('toman') NOT NULL DEFAULT 'toman',
  reversal_policy ENUM('proportional','full_refund_only','manual_approval') NOT NULL,
  status ENUM('pending','approved','payable','paid','reversed','cancelled') NOT NULL DEFAULT 'pending',
  recognized_at DATETIME DEFAULT NULL,
  payable_at DATETIME DEFAULT NULL,
  reverses_entry_id BIGINT UNSIGNED DEFAULT NULL,
  created_by BIGINT UNSIGNED DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_merchant_reward_entry_uuid (entry_uuid),
  UNIQUE KEY uq_merchant_reward_source_rule (connection_id,rule_code,source_event_uuid),
  UNIQUE KEY uq_merchant_reward_reference_rule (connection_id,rule_code,source_reference),
  UNIQUE KEY uq_merchant_reward_entry_scope (id,merchant_id,site_id,connection_id),
  KEY idx_merchant_reward_payable (recipient_user_id,status,payable_at,id),
  CONSTRAINT fk_merchant_reward_connection FOREIGN KEY (connection_id,merchant_id,site_id) REFERENCES merchant_connections (id,merchant_id,site_id) ON DELETE RESTRICT,
  CONSTRAINT fk_merchant_reward_policy FOREIGN KEY (policy_version_id,connection_id,policy_type) REFERENCES merchant_policy_versions (id,connection_id,policy_type) ON DELETE RESTRICT,
  CONSTRAINT fk_merchant_reward_contract_link FOREIGN KEY (contract_link_id,merchant_id,site_id,connection_id,contract_id) REFERENCES merchant_contract_links (id,merchant_id,site_id,connection_id,contract_id) ON DELETE RESTRICT,
  CONSTRAINT fk_merchant_reward_recipient_user FOREIGN KEY (recipient_user_id) REFERENCES users (id) ON DELETE RESTRICT,
  CONSTRAINT fk_merchant_reward_recipient_merchant FOREIGN KEY (recipient_merchant_id) REFERENCES merchant_accounts (id) ON DELETE RESTRICT,
  CONSTRAINT fk_merchant_reward_reversal FOREIGN KEY (reverses_entry_id,merchant_id,site_id,connection_id) REFERENCES merchant_reward_entries (id,merchant_id,site_id,connection_id) ON DELETE RESTRICT,
  CONSTRAINT fk_merchant_reward_creator FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE SET NULL,
  CONSTRAINT chk_merchant_reward_recipient CHECK (
    (recipient_user_id IS NOT NULL AND recipient_merchant_id IS NULL)
    OR (recipient_user_id IS NULL AND recipient_merchant_id IS NOT NULL AND recipient_merchant_id = merchant_id)
  )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS merchant_financial_reconciliations (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  reconciliation_uuid CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  liquidity_account_id BIGINT UNSIGNED NOT NULL,
  settlement_batch_id BIGINT UNSIGNED DEFAULT NULL,
  merchant_id BIGINT UNSIGNED DEFAULT NULL,
  site_id BIGINT UNSIGNED DEFAULT NULL,
  connection_id BIGINT UNSIGNED DEFAULT NULL,
  bank_reference VARCHAR(190) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  statement_reference VARCHAR(190) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  statement_amount_toman BIGINT UNSIGNED NOT NULL,
  internal_amount_toman BIGINT UNSIGNED DEFAULT NULL,
  currency_unit ENUM('toman') NOT NULL DEFAULT 'toman',
  reconciliation_status ENUM('matched','mismatch','unmatched','reviewed') NOT NULL DEFAULT 'unmatched',
  evidence_sha256 CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  reviewed_by BIGINT UNSIGNED DEFAULT NULL,
  reviewed_at DATETIME DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_merchant_financial_reconciliation_uuid (reconciliation_uuid),
  UNIQUE KEY uq_merchant_financial_reconciliation_statement (liquidity_account_id,statement_reference),
  KEY idx_merchant_financial_reconciliation_batch (settlement_batch_id,reconciliation_status,id),
  CONSTRAINT fk_merchant_financial_reconciliation_account FOREIGN KEY (liquidity_account_id) REFERENCES merchant_liquidity_accounts (id) ON DELETE RESTRICT,
  CONSTRAINT fk_merchant_financial_reconciliation_batch FOREIGN KEY (settlement_batch_id,merchant_id,site_id,connection_id) REFERENCES merchant_settlement_batches (id,merchant_id,site_id,connection_id) ON DELETE RESTRICT,
  CONSTRAINT fk_merchant_financial_reconciliation_merchant FOREIGN KEY (merchant_id) REFERENCES merchant_accounts (id) ON DELETE RESTRICT,
  CONSTRAINT fk_merchant_financial_reconciliation_site FOREIGN KEY (site_id,merchant_id) REFERENCES merchant_sites (id,merchant_id) ON DELETE RESTRICT,
  CONSTRAINT fk_merchant_financial_reconciliation_connection FOREIGN KEY (connection_id,merchant_id,site_id) REFERENCES merchant_connections (id,merchant_id,site_id) ON DELETE RESTRICT,
  CONSTRAINT fk_merchant_financial_reconciliation_reviewer FOREIGN KEY (reviewed_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- Additive test-environment public API gateway request, rate-limit, and webhook outbox schema.
-- API-created orders remain pending review and do not create or activate financial contracts.

CREATE TABLE IF NOT EXISTS merchant_api_rate_limits (
  connection_id BIGINT UNSIGNED NOT NULL,
  window_started_at DATETIME NOT NULL,
  request_count INT UNSIGNED NOT NULL DEFAULT 0,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (connection_id,window_started_at),
  KEY idx_merchant_api_rate_limit_cleanup (window_started_at),
  CONSTRAINT fk_merchant_api_rate_limit_connection FOREIGN KEY (connection_id) REFERENCES merchant_connections (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS merchant_api_idempotency (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  connection_id BIGINT UNSIGNED NOT NULL,
  idempotency_key VARCHAR(100) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  request_method VARCHAR(8) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  request_path VARCHAR(190) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  request_sha256 CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  state ENUM('processing','completed') NOT NULL DEFAULT 'processing',
  response_status SMALLINT UNSIGNED DEFAULT NULL,
  response_json LONGTEXT DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  completed_at DATETIME DEFAULT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_merchant_api_idempotency_key (connection_id,idempotency_key),
  KEY idx_merchant_api_idempotency_created (connection_id,created_at,id),
  CONSTRAINT fk_merchant_api_idempotency_connection FOREIGN KEY (connection_id) REFERENCES merchant_connections (id) ON DELETE RESTRICT,
  CONSTRAINT chk_merchant_api_idempotency_response CHECK (
    (state = 'processing' AND response_status IS NULL AND response_json IS NULL AND completed_at IS NULL)
    OR (state = 'completed' AND response_status BETWEEN 200 AND 599 AND response_json IS NOT NULL AND completed_at IS NOT NULL)
  )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS merchant_api_order_requests (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_uuid CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  merchant_id BIGINT UNSIGNED NOT NULL,
  site_id BIGINT UNSIGNED NOT NULL,
  connection_id BIGINT UNSIGNED NOT NULL,
  external_order_id VARCHAR(190) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  status ENUM('pending_review','approved','rejected','cancelled') NOT NULL DEFAULT 'pending_review',
  contract_request_uuid CHAR(36) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
  contract_request_status ENUM('not_requested','pending_review','approved','rejected') NOT NULL DEFAULT 'not_requested',
  external_customer_reference_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
  financial_policy_version_id BIGINT UNSIGNED NOT NULL,
  financial_policy_type ENUM('financial','guarantee','commission','settlement') NOT NULL DEFAULT 'financial',
  financial_policy_version_uuid CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  financial_policy_sha256 CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  cash_price_toman BIGINT UNSIGNED NOT NULL,
  down_payment_toman BIGINT UNSIGNED NOT NULL,
  financed_principal_toman BIGINT UNSIGNED NOT NULL,
  months SMALLINT UNSIGNED NOT NULL,
  monthly_rate_bps SMALLINT UNSIGNED NOT NULL,
  interest_method ENUM('flat','compound','reducing_balance') NOT NULL,
  request_sha256 CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  request_json LONGTEXT NOT NULL,
  quote_json LONGTEXT NOT NULL,
  reviewed_by BIGINT UNSIGNED DEFAULT NULL,
  reviewed_at DATETIME DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_merchant_api_order_uuid (order_uuid),
  UNIQUE KEY uq_merchant_api_order_scoped_uuid (order_uuid,merchant_id,site_id,connection_id),
  UNIQUE KEY uq_merchant_api_order_external (connection_id,external_order_id),
  UNIQUE KEY uq_merchant_api_contract_request_uuid (contract_request_uuid),
  KEY idx_merchant_api_order_review (merchant_id,status,created_at,id),
  KEY idx_merchant_api_contract_request (connection_id,contract_request_status,created_at,id),
  CONSTRAINT fk_merchant_api_order_connection FOREIGN KEY (connection_id,merchant_id,site_id) REFERENCES merchant_connections (id,merchant_id,site_id) ON DELETE RESTRICT,
  CONSTRAINT fk_merchant_api_order_site FOREIGN KEY (site_id,merchant_id) REFERENCES merchant_sites (id,merchant_id) ON DELETE RESTRICT,
  CONSTRAINT fk_merchant_api_order_merchant FOREIGN KEY (merchant_id) REFERENCES merchant_accounts (id) ON DELETE RESTRICT,
  CONSTRAINT fk_merchant_api_order_policy FOREIGN KEY (financial_policy_version_id,connection_id,financial_policy_type) REFERENCES merchant_policy_versions (id,connection_id,policy_type) ON DELETE RESTRICT,
  CONSTRAINT fk_merchant_api_order_reviewer FOREIGN KEY (reviewed_by) REFERENCES users (id) ON DELETE SET NULL,
  CONSTRAINT chk_merchant_api_order_money CHECK (
    cash_price_toman > 0 AND down_payment_toman < cash_price_toman
    AND financed_principal_toman = cash_price_toman - down_payment_toman
    AND months BETWEEN 1 AND 480 AND monthly_rate_bps <= 10000 AND financial_policy_type = 'financial'
  ),
  CONSTRAINT chk_merchant_api_contract_request CHECK (
    (contract_request_status = 'not_requested' AND contract_request_uuid IS NULL AND external_customer_reference_hash IS NULL)
    OR (contract_request_status <> 'not_requested' AND contract_request_uuid IS NOT NULL AND external_customer_reference_hash IS NOT NULL)
  )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS merchant_api_webhook_outbox (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  event_uuid CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  merchant_id BIGINT UNSIGNED NOT NULL,
  site_id BIGINT UNSIGNED NOT NULL,
  connection_id BIGINT UNSIGNED NOT NULL,
  event_type VARCHAR(80) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  source_uuid CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  payload_json LONGTEXT NOT NULL,
  payload_sha256 CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  delivery_status ENUM('queued','processing','delivered','dead_letter') NOT NULL DEFAULT 'queued',
  attempt_count SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  next_attempt_at DATETIME DEFAULT NULL,
  last_http_status SMALLINT UNSIGNED DEFAULT NULL,
  last_response_sha256 CHAR(64) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
  last_error_code VARCHAR(80) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_merchant_api_webhook_event_uuid (event_uuid),
  UNIQUE KEY uq_merchant_api_webhook_source (connection_id,event_type,source_uuid),
  KEY idx_merchant_api_webhook_delivery (connection_id,delivery_status,next_attempt_at,id),
  CONSTRAINT fk_merchant_api_webhook_order FOREIGN KEY (source_uuid,merchant_id,site_id,connection_id) REFERENCES merchant_api_order_requests (order_uuid,merchant_id,site_id,connection_id) ON DELETE RESTRICT,
  CONSTRAINT fk_merchant_api_webhook_connection FOREIGN KEY (connection_id,merchant_id,site_id) REFERENCES merchant_connections (id,merchant_id,site_id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- Phase 7 WooCommerce quote snapshot.
-- Additive, tenant-scoped storage for issued quote snapshots consumed by checkout orders.
CREATE TABLE IF NOT EXISTS merchant_api_quotes (
  quote_uuid CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  merchant_id BIGINT UNSIGNED NOT NULL,
  site_id BIGINT UNSIGNED NOT NULL,
  connection_id BIGINT UNSIGNED NOT NULL,
  policy_version_uuid CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  request_sha256 CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  request_json LONGTEXT NOT NULL,
  quote_json LONGTEXT NOT NULL,
  expires_at_epoch BIGINT UNSIGNED NOT NULL,
  consumed_order_uuid CHAR(36) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  consumed_at DATETIME DEFAULT NULL,
  PRIMARY KEY (quote_uuid),
  UNIQUE KEY uq_merchant_api_quote_consumed_order (consumed_order_uuid),
  KEY idx_merchant_api_quote_scope (connection_id,merchant_id,site_id,expires_at_epoch),
  KEY idx_merchant_api_quote_expiry (expires_at_epoch),
  CONSTRAINT fk_merchant_api_quote_connection FOREIGN KEY (connection_id,merchant_id,site_id) REFERENCES merchant_connections (id,merchant_id,site_id) ON DELETE RESTRICT,
  CONSTRAINT fk_merchant_api_quote_site FOREIGN KEY (site_id,merchant_id) REFERENCES merchant_sites (id,merchant_id) ON DELETE RESTRICT,
  CONSTRAINT fk_merchant_api_quote_merchant FOREIGN KEY (merchant_id) REFERENCES merchant_accounts (id) ON DELETE RESTRICT,
  CONSTRAINT chk_merchant_api_quote_consumption CHECK (
    (consumed_order_uuid IS NULL AND consumed_at IS NULL)
    OR (consumed_order_uuid IS NOT NULL AND consumed_at IS NOT NULL)
  )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Contract financial versioning (v7.0.4). Historical contracts are not
-- backfilled here: application code records an explicit incomplete legacy baseline.
CREATE TABLE IF NOT EXISTS contract_financial_versions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  contract_id BIGINT UNSIGNED NOT NULL,
  version_number INT UNSIGNED NOT NULL,
  parent_version_id BIGINT UNSIGNED NULL,
  source_amendment_id BIGINT UNSIGNED NULL,
  provenance VARCHAR(96) NOT NULL,
  history_complete TINYINT(1) NOT NULL DEFAULT 0,
  is_current TINYINT(1) NOT NULL DEFAULT 0,
  terms_snapshot_json LONGTEXT NOT NULL,
  schedule_snapshot_json LONGTEXT NOT NULL,
  calculation_version VARCHAR(64) NOT NULL,
  content_hash CHAR(64) NOT NULL,
  created_by BIGINT UNSIGNED NULL,
  effective_from DATE NOT NULL,
  document_version_id BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_contract_financial_version (contract_id, version_number),
  UNIQUE KEY uq_contract_financial_source_amendment (source_amendment_id),
  KEY idx_contract_financial_current (contract_id, is_current, version_number),
  KEY idx_contract_financial_parent (parent_version_id),
  KEY idx_contract_financial_document (document_version_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS contract_amendments (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  contract_id BIGINT UNSIGNED NOT NULL,
  amendment_number INT UNSIGNED NOT NULL,
  base_version_id BIGINT UNSIGNED NOT NULL,
  result_version_id BIGINT UNSIGNED NULL,
  status VARCHAR(32) NOT NULL,
  reason TEXT NOT NULL,
  effective_on DATE NOT NULL,
  base_fingerprint CHAR(64) NOT NULL,
  requested_changes_json LONGTEXT NOT NULL,
  before_snapshot_json LONGTEXT NOT NULL,
  proposed_snapshot_json LONGTEXT NOT NULL,
  impact_snapshot_json LONGTEXT NOT NULL,
  requested_by BIGINT UNSIGNED NOT NULL,
  requested_at DATETIME NOT NULL,
  approved_by BIGINT UNSIGNED NULL,
  approved_at DATETIME NULL,
  rejected_by BIGINT UNSIGNED NULL,
  rejected_at DATETIME NULL,
  rejection_reason TEXT NULL,
  applied_by BIGINT UNSIGNED NULL,
  applied_at DATETIME NULL,
  document_version_id BIGINT UNSIGNED NULL,
  idempotency_key VARCHAR(100) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_contract_amendment_number (contract_id, amendment_number),
  UNIQUE KEY uq_contract_amendment_idempotency (contract_id, idempotency_key),
  KEY idx_contract_amendment_status (contract_id, status, requested_at),
  KEY idx_contract_amendment_base_version (base_version_id),
  KEY idx_contract_amendment_result_version (result_version_id),
  KEY idx_contract_amendment_document (document_version_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS contract_amendment_history (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  amendment_id BIGINT UNSIGNED NOT NULL,
  contract_id BIGINT UNSIGNED NOT NULL,
  action VARCHAR(48) NOT NULL,
  actor_id BIGINT UNSIGNED NULL,
  old_status VARCHAR(32) NULL,
  new_status VARCHAR(32) NULL,
  reason TEXT NULL,
  metadata_json LONGTEXT NULL,
  request_id VARCHAR(64) NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_contract_amendment_history (amendment_id, created_at, id),
  KEY idx_contract_amendment_history_contract (contract_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Keep fresh installations aligned with the November 2026 additive migrations.
CREATE TABLE IF NOT EXISTS legal_referral_requests (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    contract_id BIGINT UNSIGNED NOT NULL,
    requested_by BIGINT UNSIGNED NOT NULL,
    reason VARCHAR(190) NOT NULL,
    notes TEXT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'pending',
    legal_case_id BIGINT UNSIGNED NULL,
    reviewed_by BIGINT UNSIGNED NULL,
    reviewed_at DATETIME NULL,
    rejection_reason VARCHAR(500) NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NULL,
    KEY idx_legal_referral_request_queue (status, created_at),
    KEY idx_legal_referral_request_contract (contract_id, status),
    KEY idx_legal_referral_request_actor (requested_by, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_mfa_factors (
    user_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
    secret_ciphertext TEXT NOT NULL,
    recovery_codes_json TEXT NOT NULL,
    last_used_step BIGINT NULL,
    enabled_at DATETIME NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NULL,
    KEY idx_user_mfa_enabled (enabled_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS service_requests (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reference CHAR(24) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    customer_id BIGINT UNSIGNED NOT NULL,
    type VARCHAR(40) NOT NULL,
    status VARCHAR(32) NOT NULL,
    subject VARCHAR(160) NOT NULL,
    submission_key CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    UNIQUE KEY uq_service_request_reference (reference),
    UNIQUE KEY uq_service_request_submission (customer_id, submission_key),
    KEY idx_service_request_customer (customer_id, id),
    KEY idx_service_request_created (customer_id, created_at),
    KEY idx_service_request_queue (status, id),
    CONSTRAINT fk_service_request_customer FOREIGN KEY (customer_id) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS service_request_events (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    request_id BIGINT UNSIGNED NOT NULL,
    actor_id BIGINT UNSIGNED NULL,
    status VARCHAR(32) NOT NULL,
    message TEXT NOT NULL,
    created_at DATETIME NOT NULL,
    KEY idx_service_request_event_timeline (request_id, id),
    CONSTRAINT fk_service_event_request FOREIGN KEY (request_id) REFERENCES service_requests (id),
    CONSTRAINT fk_service_event_actor FOREIGN KEY (actor_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
