--
-- PostgreSQL database dump
--

\restrict MifAdaUcEK128DslqU5c2rYHtkNJYuRILfKle0GnUlFJ1oz8tet2EY1HA6qYc7J

-- Dumped from database version 17.12
-- Dumped by pg_dump version 17.12

SET statement_timeout = 0;
SET lock_timeout = 0;
SET idle_in_transaction_session_timeout = 0;
SET transaction_timeout = 0;
SET client_encoding = 'UTF8';
SET standard_conforming_strings = on;
SELECT pg_catalog.set_config('search_path', '', false);
SET check_function_bodies = false;
SET xmloption = content;
SET client_min_messages = warning;
SET row_security = off;

--
-- Name: public; Type: SCHEMA; Schema: -; Owner: -
--

CREATE SCHEMA public;


--
-- Name: SCHEMA public; Type: COMMENT; Schema: -; Owner: -
--

COMMENT ON SCHEMA public IS 'standard public schema';


--
-- Name: dataset_nature; Type: TYPE; Schema: public; Owner: -
--

CREATE TYPE public.dataset_nature AS ENUM (
    'STATISTICAL_TIMESERIES',
    'DIRECTORY_CATALOG',
    'DOCUMENT_COLLECTION',
    'SPATIAL_GEOGRAPHIC',
    'MEDIA_INFOGRAPHIC'
);


--
-- Name: approve_promotion(text, text, text, text, text); Type: FUNCTION; Schema: public; Owner: -
--

CREATE FUNCTION public.approve_promotion(p_ticket_id text, p_actor_id text, p_actor_name text, p_actor_role text, p_note text DEFAULT NULL::text) RETURNS jsonb
    LANGUAGE plpgsql SECURITY DEFINER
    SET search_path TO 'public'
    AS $$
declare
  t record;
  v_dataset uuid;
  v_from text;
  v_lifecycle text;
  v_audit_id text;
begin
  select * into t from public.promotion_tickets where id = p_ticket_id for update;
  if not found then
    raise exception 'TIKET_TIDAK_ADA: %', p_ticket_id;
  end if;
  if t.review_status <> 'pending_review' then
    raise exception 'STATUS_TIDAK_VALID: tiket berstatus %', t.review_status;
  end if;

  -- Urutan state machine yang sah: draft_opd → provisional → validated_bps → final_public.
  v_from := t.current_status;
  if v_from not in ('draft_opd', 'provisional', 'validated_bps') then
    raise exception 'TRANSISI_TIDAK_SAH: dari %', v_from;
  end if;
  if t.requested_status <> 'final_public' then
    raise exception 'TARGET_TIDAK_SAH: %', t.requested_status;
  end if;

  -- Pemetaan ke lifecycle_status pada tabel datasets.
  v_lifecycle := case v_from
    when 'draft_opd' then 'verifikasi_walidata'
    when 'provisional' then 'verifikasi_walidata'
    when 'validated_bps' then 'published'
    else 'draft'
  end;

  -- dataset_id pada tiket bisa UUID atau slug lama.
  begin
    v_dataset := t.dataset_id::uuid;
  exception when invalid_text_representation then
    select id into v_dataset from public.datasets where slug = t.dataset_id limit 1;
  end;
  if v_dataset is null then
    raise exception 'DATASET_TIDAK_ADA: %', t.dataset_id;
  end if;

  update public.promotion_tickets
     set review_status = 'approved',
         walidata_reviewer_name = p_actor_name,
         walidata_reviewer_nip = p_actor_id,
         reviewed_at = now(),
         review_notes = p_note
   where id = p_ticket_id;

  update public.datasets
     set lifecycle_status = v_lifecycle,
         updated_at = now()
   where id = v_dataset;

  v_audit_id := 'audit-promosi-' || p_ticket_id;
  insert into public.audit_logs (
    id, activity_type, actor_name, actor_nip, actor_role,
    organization_name, dataset_id, dataset_title, notes
  ) values (
    v_audit_id, 'PERSETUJUAN_PROMOSI', p_actor_name, p_actor_id, p_actor_role,
    t.organization_name, t.dataset_id, t.dataset_title,
    coalesce(p_note, 'Promosi disetujui: ' || v_from || ' → ' || v_lifecycle)
  )
  on conflict (id) do nothing;

  return jsonb_build_object(
    'ticket_id', p_ticket_id,
    'dataset_id', v_dataset,
    'from_status', v_from,
    'lifecycle_status', v_lifecycle,
    'approved_by', p_actor_id,
    'approved_at', now()
  );
end $$;


--
-- Name: catalog_record_stats(); Type: FUNCTION; Schema: public; Owner: -
--

CREATE FUNCTION public.catalog_record_stats() RETURNS TABLE(dataset_id uuid, records_count bigint, coverage_years integer[], has_spatial boolean, latest_year integer, latest_value double precision, previous_value double precision, provisional_count bigint)
    LANGUAGE sql STABLE
    SET search_path TO 'public'
    AS $$
  select
    r.dataset_id,
    count(*)::bigint,
    array_agg(distinct r.year order by r.year)::integer[],
    coalesce(bool_or(r.region_code <> '6100'), false),
    max(r.year)::integer,
    (array_agg(r.value order by r.year desc, r.period_value desc nulls last))[1]::double precision,
    (array_agg(r.value order by r.year desc, r.period_value desc nulls last))[2]::double precision,
    count(*) filter (where coalesce(r.status, 'final') <> 'final')::bigint
  from public.data_records r
  where r.validation_status is distinct from 'needs_review'
  group by r.dataset_id;
$$;


--
-- Name: datasets_sync_search_vector(); Type: FUNCTION; Schema: public; Owner: -
--

CREATE FUNCTION public.datasets_sync_search_vector() RETURNS trigger
    LANGUAGE plpgsql
    AS $$
DECLARE
    v_org_name TEXT := '';
    v_topic_name TEXT := '';
    v_cfg regconfig := 'simple'::regconfig;
BEGIN
    SELECT COALESCE(name, '') INTO v_org_name
    FROM public.organizations WHERE id = NEW.organization_id;

    SELECT COALESCE(name, '') INTO v_topic_name
    FROM public.topics WHERE id = NEW.topic_id;

    IF EXISTS (SELECT 1 FROM pg_ts_config WHERE cfgname = 'indonesian') THEN
        v_cfg := 'indonesian'::regconfig;
    END IF;

    NEW.search_vector :=
        setweight(to_tsvector(v_cfg, COALESCE(NEW.title, '')), 'A') ||
        setweight(to_tsvector(v_cfg, COALESCE(v_topic_name, '') || ' ' || COALESCE(v_org_name, '')), 'B') ||
        setweight(to_tsvector(v_cfg, COALESCE(NEW.description, '') || ' ' || COALESCE(NEW.slug, '')), 'C');

    RETURN NEW;
END;
$$;


--
-- Name: ingest_data_records(uuid, text, text, text, jsonb); Type: FUNCTION; Schema: public; Owner: -
--

CREATE FUNCTION public.ingest_data_records(p_dataset_id uuid, p_actor_id text, p_filename text, p_uploaded_by text, p_rows jsonb) RETURNS jsonb
    LANGUAGE plpgsql
    SET search_path TO 'public'
    AS $$
DECLARE
  v_total integer;
  v_inserted integer := 0;
  v_updated integer := 0;
  v_invalid text;
BEGIN
  IF p_actor_id IS NULL OR btrim(p_actor_id) = '' THEN
    RAISE EXCEPTION 'ACTOR_REQUIRED';
  END IF;

  IF p_dataset_id IS NULL THEN
    RAISE EXCEPTION 'DATASET_REQUIRED';
  END IF;

  IF NOT EXISTS (SELECT 1 FROM public.datasets WHERE id = p_dataset_id) THEN
    RAISE EXCEPTION 'DATASET_NOT_FOUND';
  END IF;

  IF p_rows IS NULL OR jsonb_typeof(p_rows) <> 'array' THEN
    RAISE EXCEPTION 'INVALID_ROWS';
  END IF;

  v_total := jsonb_array_length(p_rows);
  IF v_total = 0 THEN
    RAISE EXCEPTION 'NO_ROWS';
  END IF;
  IF v_total > 5000 THEN
    RAISE EXCEPTION 'TOO_MANY_ROWS';
  END IF;

  -- Wilayah wajib ada di master.
  SELECT COALESCE(r->>'region_code', '')
    INTO v_invalid
    FROM jsonb_array_elements(p_rows) r
   WHERE COALESCE(r->>'region_code', '') = ''
      OR NOT EXISTS (
        SELECT 1 FROM public.regions g WHERE g.code = r->>'region_code'
      )
   LIMIT 1;
  IF v_invalid IS NOT NULL THEN
    RAISE EXCEPTION 'REGION_NOT_FOUND:%', v_invalid;
  END IF;

  -- Status hanya final|provisional|estimasi.
  SELECT COALESCE(r->>'status', '')
    INTO v_invalid
    FROM jsonb_array_elements(p_rows) r
   WHERE COALESCE(r->>'status', '') NOT IN ('final', 'provisional', 'estimasi')
   LIMIT 1;
  IF v_invalid IS NOT NULL THEN
    RAISE EXCEPTION 'INVALID_STATUS:%', v_invalid;
  END IF;

  -- Source hanya nilai yang diizinkan check constraint.
  SELECT COALESCE(r->>'source', 'excel')
    INTO v_invalid
    FROM jsonb_array_elements(p_rows) r
   WHERE COALESCE(r->>'source', 'excel') NOT IN ('excel', 'harvest', 'api', 'manual')
   LIMIT 1;
  IF v_invalid IS NOT NULL THEN
    RAISE EXCEPTION 'INVALID_SOURCE:%', v_invalid;
  END IF;

  -- Kategori, bila diisi, harus milik dataset yang sama.
  SELECT COALESCE(r->>'category_id', '')
    INTO v_invalid
    FROM jsonb_array_elements(p_rows) r
   WHERE COALESCE(r->>'category_id', '') <> ''
     AND NOT EXISTS (
       SELECT 1
         FROM public.categories c
        WHERE c.id = (r->>'category_id')::uuid
          AND c.dataset_id = p_dataset_id
     )
   LIMIT 1;
  IF v_invalid IS NOT NULL THEN
    RAISE EXCEPTION 'CATEGORY_NOT_FOUND:%', v_invalid;
  END IF;

  WITH input AS (
    SELECT
      p_dataset_id AS dataset_id,
      r->>'region_code' AS region_code,
      NULLIF(r->>'category_id', '')::uuid AS category_id,
      (r->>'year')::smallint AS year,
      COALESCE(NULLIF(r->>'period_type', ''), 'tahunan') AS period_type,
      COALESCE(NULLIF(r->>'period_label', ''), r->>'year') AS period_label,
      NULLIF(r->>'period_value', '')::smallint AS period_value,
      (r->>'value')::numeric AS value,
      COALESCE(NULLIF(r->>'status', ''), 'provisional') AS status,
      COALESCE(NULLIF(r->>'source', ''), 'excel') AS source
    FROM jsonb_array_elements(p_rows) r
  ),
  upserted AS (
    INSERT INTO public.data_records
      (dataset_id, region_code, category_id, year, period_type,
       period_value, period_label, value, status, source)
    SELECT
      dataset_id, region_code, category_id, year, period_type,
      period_value, period_label, value, status, source
      FROM input
    ON CONFLICT ON CONSTRAINT data_records_unique_key
    DO UPDATE SET
      value = EXCLUDED.value,
      status = EXCLUDED.status,
      source = EXCLUDED.source
    RETURNING (xmax = 0) AS inserted
  )
  SELECT
    COUNT(*) FILTER (WHERE inserted),
    COUNT(*) FILTER (WHERE NOT inserted)
    INTO v_inserted, v_updated
    FROM upserted;

  INSERT INTO public.import_logs
    (dataset_id, filename, total_rows, inserted_rows, conflict_rows, uploaded_by)
  VALUES (
    p_dataset_id,
    COALESCE(NULLIF(btrim(p_filename), ''), 'upload_tidy_data.csv'),
    v_total,
    v_inserted,
    v_updated,
    COALESCE(NULLIF(btrim(p_uploaded_by), ''), 'Sistem')
  );

  RETURN jsonb_build_object(
    'persisted', true,
    'total_rows', v_total,
    'inserted_rows', v_inserted,
    'updated_rows', v_updated,
    'conflict_rows', v_updated
  );
END;
$$;


--
-- Name: FUNCTION ingest_data_records(p_dataset_id uuid, p_actor_id text, p_filename text, p_uploaded_by text, p_rows jsonb); Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON FUNCTION public.ingest_data_records(p_dataset_id uuid, p_actor_id text, p_filename text, p_uploaded_by text, p_rows jsonb) IS 'Phase 40B: upsert data_records + import_logs atomik; otorisasi role di route.';


--
-- Name: merge_organizations(uuid, uuid, text, text, text, text); Type: FUNCTION; Schema: public; Owner: -
--

CREATE FUNCTION public.merge_organizations(p_source_id uuid, p_target_id uuid, p_actor_id text, p_actor_name text, p_actor_nip text DEFAULT '-'::text, p_actor_role text DEFAULT 'walidata_diskominfo'::text) RETURNS jsonb
    LANGUAGE plpgsql SECURITY DEFINER
    SET search_path TO 'public'
    AS $$
DECLARE
    v_source RECORD;
    v_target RECORD;
    v_moved_datasets INT := 0;
    v_moved_schedules INT := 0;
    v_moved_officers INT := 0;
    v_merged_aliases TEXT[];
    v_source_kode TEXT;
    v_target_kode TEXT;
    v_temp_kode TEXT;
BEGIN
    IF p_source_id IS NULL OR p_target_id IS NULL THEN
        RAISE EXCEPTION 'p_source_id dan p_target_id wajib diisi';
    END IF;
    IF p_source_id = p_target_id THEN
        RAISE EXCEPTION 'Organisasi sumber dan target tidak boleh sama';
    END IF;

    SELECT * INTO v_source FROM public.organizations WHERE id = p_source_id FOR UPDATE;
    IF NOT FOUND THEN
        RAISE EXCEPTION 'Organisasi sumber (%) tidak ditemukan', p_source_id;
    END IF;

    SELECT * INTO v_target FROM public.organizations WHERE id = p_target_id FOR UPDATE;
    IF NOT FOUND THEN
        RAISE EXCEPTION 'Organisasi target (%) tidak ditemukan', p_target_id;
    END IF;

    IF v_target.merged_into_id IS NOT NULL THEN
        RAISE EXCEPTION 'Organisasi target (%) sudah digabung ke entitas lain', p_target_id;
    END IF;

    -- 1. Pindahkan seluruh dataset ke organisasi target
    UPDATE public.datasets
    SET organization_id = p_target_id,
        updated_at = NOW()
    WHERE organization_id = p_source_id;
    GET DIAGNOSTICS v_moved_datasets = ROW_COUNT;

    -- 2. Rekonsiliasi kode_opd, jadwal_rilis_opd, dan officer_profiles
    v_source_kode := v_source.kode_opd;
    v_target_kode := v_target.kode_opd;

    IF v_source_kode IS NOT NULL THEN
        IF v_target_kode IS NULL THEN
            -- Pindahkan kode_opd via sentinel sementara agar ON UPDATE CASCADE + NOT NULL pada jadwal_rilis_opd tidak gagal
            v_temp_kode := '__merging_' || p_source_id::TEXT;
            UPDATE public.organizations SET kode_opd = v_temp_kode WHERE id = p_source_id;
            UPDATE public.organizations SET kode_opd = v_source_kode WHERE id = p_target_id;

            UPDATE public.jadwal_rilis_opd
            SET kode_opd = v_source_kode,
                producer_name = v_target.name,
                updated_at = NOW(),
                updated_by = p_actor_id
            WHERE kode_opd = v_temp_kode;
            GET DIAGNOSTICS v_moved_schedules = ROW_COUNT;

            UPDATE public.officer_profiles
            SET kode_opd = v_source_kode,
                organization_name = v_target.name,
                organization_slug = v_target.slug,
                updated_at = NOW()
            WHERE kode_opd = v_temp_kode
               OR organization_slug = v_source.slug;
            GET DIAGNOSTICS v_moved_officers = ROW_COUNT;

            UPDATE public.organizations SET kode_opd = NULL WHERE id = p_source_id;
            v_target_kode := v_source_kode;
        ELSE
            -- Hindari tabrakan unique (kode_opd, title) pada jadwal_rilis_opd
            DELETE FROM public.jadwal_rilis_opd s
            WHERE s.kode_opd = v_source_kode
              AND EXISTS (
                  SELECT 1 FROM public.jadwal_rilis_opd t
                  WHERE t.kode_opd = v_target_kode
                    AND t.title = s.title
              );

            UPDATE public.jadwal_rilis_opd
            SET kode_opd = v_target_kode,
                producer_name = v_target.name,
                updated_at = NOW(),
                updated_by = p_actor_id
            WHERE kode_opd = v_source_kode;
            GET DIAGNOSTICS v_moved_schedules = ROW_COUNT;

            UPDATE public.officer_profiles
            SET kode_opd = v_target_kode,
                organization_name = v_target.name,
                organization_slug = v_target.slug,
                updated_at = NOW()
            WHERE kode_opd = v_source_kode
               OR organization_slug = v_source.slug;
            GET DIAGNOSTICS v_moved_officers = ROW_COUNT;
        END IF;
    ELSE
        UPDATE public.officer_profiles
        SET organization_name = v_target.name,
            organization_slug = v_target.slug,
            updated_at = NOW()
        WHERE organization_slug = v_source.slug;
        GET DIAGNOSTICS v_moved_officers = ROW_COUNT;
    END IF;

    -- 3. Gabungkan alias_names ke organisasi target
    SELECT COALESCE(ARRAY_AGG(DISTINCT alias_val), '{}'::text[])
    INTO v_merged_aliases
    FROM (
        SELECT UNNEST(COALESCE(v_target.alias_names, '{}'::text[])) AS alias_val
        UNION
        SELECT UNNEST(COALESCE(v_source.alias_names, '{}'::text[]))
        UNION
        SELECT v_source.name
        UNION
        SELECT v_source.slug
    ) sub
    WHERE NULLIF(TRIM(alias_val), '') IS NOT NULL
      AND LOWER(TRIM(alias_val)) <> LOWER(TRIM(v_target.name));

    UPDATE public.organizations
    SET alias_names = v_merged_aliases,
        is_active = TRUE,
        updated_at = NOW()
    WHERE id = p_target_id;

    -- 4. Arsipkan organisasi sumber (non-destruktif)
    UPDATE public.organizations
    SET is_active = FALSE,
        merged_into_id = p_target_id,
        merged_at = NOW(),
        merged_by = p_actor_id,
        updated_at = NOW()
    WHERE id = p_source_id;

    -- 5. Catat jejak audit
    INSERT INTO public.audit_logs (
        id,
        timestamp,
        activity_type,
        actor_id,
        actor_name,
        actor_nip,
        actor_role,
        organization_name,
        entity_type,
        entity_id,
        notes,
        metadata
    ) VALUES (
        'audit-merge-' || EXTRACT(EPOCH FROM NOW())::BIGINT || '-' || SUBSTRING(uuid_generate_v4()::TEXT, 1, 8),
        NOW(),
        'MERGE_ORGANIZATION',
        p_actor_id,
        COALESCE(NULLIF(p_actor_name, ''), 'Administrator'),
        COALESCE(NULLIF(p_actor_nip, ''), '-'),
        COALESCE(NULLIF(p_actor_role, ''), 'walidata_diskominfo'),
        v_target.name,
        'organization',
        p_target_id::TEXT,
        format('Menggabungkan OPD "%s" (%s) ke "%s" (%s): %s dataset dipindahkan.',
               v_source.name, p_source_id, v_target.name, p_target_id, v_moved_datasets),
        jsonb_build_object(
            'source_id', p_source_id,
            'source_slug', v_source.slug,
            'source_kode_opd', v_source_kode,
            'target_id', p_target_id,
            'target_slug', v_target.slug,
            'target_kode_opd', v_target_kode,
            'moved_datasets', v_moved_datasets,
            'moved_schedules', v_moved_schedules,
            'moved_officers', v_moved_officers
        )
    );

    RETURN jsonb_build_object(
        'source_id', p_source_id,
        'target_id', p_target_id,
        'moved_datasets', v_moved_datasets,
        'moved_schedules', v_moved_schedules,
        'moved_officers', v_moved_officers
    );
END;
$$;


--
-- Name: revise_data_record(bigint, numeric, text, text, text, text, text, text, text); Type: FUNCTION; Schema: public; Owner: -
--

CREATE FUNCTION public.revise_data_record(p_record_id bigint, p_new_value numeric, p_new_status text DEFAULT NULL::text, p_note text DEFAULT NULL::text, p_reason_note text DEFAULT NULL::text, p_actor_id text DEFAULT NULL::text, p_actor_name text DEFAULT 'Walidata'::text, p_actor_nip text DEFAULT '-'::text, p_actor_role text DEFAULT 'walidata_diskominfo'::text) RETURNS jsonb
    LANGUAGE plpgsql SECURITY DEFINER
    SET search_path TO 'public'
    AS $$
DECLARE
    v_rec RECORD;
    v_ds RECORD;
    v_reg_name TEXT;
    v_final_status TEXT;
    v_changed_by TEXT;
BEGIN
    IF p_record_id IS NULL THEN
        RAISE EXCEPTION 'p_record_id wajib diisi';
    END IF;
    IF p_new_value IS NULL THEN
        RAISE EXCEPTION 'p_new_value wajib diisi';
    END IF;
    IF p_reason_note IS NULL OR TRIM(p_reason_note) = '' THEN
        RAISE EXCEPTION 'Alasan revisi (p_reason_note) wajib diisi untuk jejak audit';
    END IF;

    SELECT * INTO v_rec FROM public.data_records WHERE id = p_record_id FOR UPDATE;
    IF NOT FOUND THEN
        RAISE EXCEPTION 'Data record (%) tidak ditemukan', p_record_id;
    END IF;

    SELECT id, title, unit INTO v_ds FROM public.datasets WHERE id = v_rec.dataset_id;
    SELECT name INTO v_reg_name FROM public.regions WHERE code = v_rec.region_code;

    v_final_status := COALESCE(NULLIF(TRIM(p_new_status), ''), v_rec.status, 'final');
    IF v_final_status NOT IN ('final', 'provisional', 'estimasi') THEN
        RAISE EXCEPTION 'Status record tidak valid: %', v_final_status;
    END IF;

    v_changed_by := format('%s [NIP: %s]', COALESCE(NULLIF(p_actor_name, ''), 'Walidata'), COALESCE(NULLIF(p_actor_nip, ''), '-'));

    -- 1. Perbarui `data_records` dan tandai `source = 'manual'` agar kebal timpaan auto-harvest
    UPDATE public.data_records
    SET value = p_new_value,
        status = v_final_status,
        note = COALESCE(p_note, note),
        source = 'manual',
        updated_at = NOW(),
        updated_by = p_actor_id
    WHERE id = p_record_id;

    -- 2. Rekam riwayat anti-ghost-data ke `record_revisions`
    INSERT INTO public.record_revisions (
        record_id,
        dataset_id,
        old_value,
        new_value,
        old_status,
        new_status,
        changed_by,
        actor_id,
        actor_nip,
        reason_note,
        region_code,
        year,
        period_type,
        period_value
    ) VALUES (
        p_record_id,
        v_rec.dataset_id,
        v_rec.value,
        p_new_value,
        v_rec.status,
        v_final_status,
        v_changed_by,
        p_actor_id,
        p_actor_nip,
        TRIM(p_reason_note),
        v_rec.region_code,
        v_rec.year,
        v_rec.period_type,
        v_rec.period_value
    );

    -- 3. Catat ke `audit_logs`
    INSERT INTO public.audit_logs (
        id,
        timestamp,
        activity_type,
        actor_id,
        actor_name,
        actor_nip,
        actor_role,
        dataset_id,
        dataset_title,
        region_code,
        region_name,
        year,
        old_value,
        new_value,
        unit,
        entity_type,
        entity_id,
        notes,
        metadata
    ) VALUES (
        'audit-rev-' || EXTRACT(EPOCH FROM NOW())::BIGINT || '-' || SUBSTRING(uuid_generate_v4()::TEXT, 1, 8),
        NOW(),
        'INLINE_EDIT_RECORD',
        p_actor_id,
        COALESCE(NULLIF(p_actor_name, ''), 'Walidata'),
        COALESCE(NULLIF(p_actor_nip, ''), '-'),
        COALESCE(NULLIF(p_actor_role, ''), 'walidata_diskominfo'),
        v_rec.dataset_id::TEXT,
        v_ds.title,
        v_rec.region_code,
        v_reg_name,
        v_rec.year,
        v_rec.value,
        p_new_value,
        v_ds.unit,
        'data_record',
        p_record_id::TEXT,
        TRIM(p_reason_note),
        jsonb_build_object(
            'period_type', v_rec.period_type,
            'period_value', v_rec.period_value,
            'old_status', v_rec.status,
            'new_status', v_final_status,
            'protected_source', 'manual'
        )
    );

    RETURN jsonb_build_object(
        'record_id', p_record_id,
        'dataset_id', v_rec.dataset_id,
        'old_value', v_rec.value,
        'new_value', p_new_value,
        'old_status', v_rec.status,
        'new_status', v_final_status,
        'source', 'manual'
    );
END;
$$;


--
-- Name: search_datasets(text, text, text, integer, integer); Type: FUNCTION; Schema: public; Owner: -
--

CREATE FUNCTION public.search_datasets(query_text text, topic_slug text DEFAULT NULL::text, org_slug text DEFAULT NULL::text, result_limit integer DEFAULT 10, result_offset integer DEFAULT 0) RETURNS TABLE(id uuid, slug text, title text, description text, rank real)
    LANGUAGE sql STABLE
    SET search_path TO 'public'
    AS $$
  select d.id, d.slug, d.title, d.description,
         ts_rank(
           setweight(to_tsvector('indonesian', coalesce(d.title, '')), 'A') ||
           setweight(to_tsvector('indonesian', coalesce(d.description, '')), 'B'),
           plainto_tsquery('indonesian', query_text)
         ) as rank
  from public.datasets d
  left join public.topics t on t.id = d.topic_id
  left join public.organizations o on o.id = d.organization_id
  where (
      query_text is null or btrim(query_text) = '' or
      (
        setweight(to_tsvector('indonesian', coalesce(d.title, '')), 'A') ||
        setweight(to_tsvector('indonesian', coalesce(d.description, '')), 'B')
      ) @@ plainto_tsquery('indonesian', query_text)
    )
    and (topic_slug is null or t.slug = topic_slug)
    and (org_slug is null or o.slug = org_slug)
  order by rank desc, d.title asc
  limit least(greatest(result_limit, 1), 50)
  offset greatest(result_offset, 0);
$$;


SET default_tablespace = '';

SET default_table_access_method = heap;

--
-- Name: audit_logs; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.audit_logs (
    id character varying(60) NOT NULL,
    "timestamp" timestamp with time zone DEFAULT now() NOT NULL,
    activity_type character varying(60) NOT NULL,
    actor_name character varying(255) NOT NULL,
    actor_nip character varying(50) NOT NULL,
    actor_role character varying(50) NOT NULL,
    organization_name character varying(255),
    dataset_id character varying(80),
    dataset_title text,
    region_code character varying(8),
    region_name character varying(120),
    year smallint,
    old_value numeric(18,4),
    new_value numeric(18,4),
    unit character varying(80),
    notes text NOT NULL,
    ip_address character varying(64),
    created_at timestamp with time zone DEFAULT now(),
    actor_id character varying(50),
    entity_type character varying(50),
    entity_id character varying(120),
    metadata jsonb DEFAULT '{}'::jsonb NOT NULL,
    CONSTRAINT audit_logs_activity_type_check CHECK (((activity_type)::text = ANY (ARRAY[('REVISI_ANGKA'::character varying)::text, ('PENGAJUAN_PROMOSI'::character varying)::text, ('PERSETUJUAN_PROMOSI'::character varying)::text, ('PENOLAKAN_PROMOSI'::character varying)::text, ('VERIFIKASI_BPS'::character varying)::text, ('CEGAH_UNDUH'::character varying)::text, ('AUTH_LOGIN'::character varying)::text, ('AUTH_LOGIN_FAILED'::character varying)::text, ('AUTH_LOGOUT'::character varying)::text, ('AUTH_SWITCH'::character varying)::text, ('AUTH_SWITCH_DENIED'::character varying)::text, ('LOGIN_SUCCESS'::character varying)::text, ('LOGIN_FAILED'::character varying)::text, ('LOGOUT'::character varying)::text, ('DEMO_LOGIN'::character varying)::text, ('PERSONA_SWITCH'::character varying)::text, ('PERSONA_SWITCH_DENIED'::character varying)::text, ('ADMIN_ACTIVITY'::character varying)::text, ('CREATE_DATASET'::character varying)::text, ('UPDATE_DATASET'::character varying)::text, ('ARCHIVE_DATASET'::character varying)::text, ('DELETE_DATASET'::character varying)::text, ('FEATURED_UPDATE'::character varying)::text, ('INGESTION_DATA'::character varying)::text, ('UPSERT_MSIND'::character varying)::text, ('CRUD_INDICATOR'::character varying)::text, ('CRUD_CATEGORY'::character varying)::text, ('CRUD_RESOURCE'::character varying)::text, ('CRUD_DIRECTORY'::character varying)::text, ('CRUD_TARGET'::character varying)::text, ('CRUD_TOPIC'::character varying)::text, ('CRUD_ORGANIZATION'::character varying)::text, ('MERGE_ORGANIZATION'::character varying)::text, ('CRUD_REGION'::character varying)::text, ('CRUD_SPATIAL_LAYER'::character varying)::text, ('CRUD_JADWAL_RILIS'::character varying)::text, ('LOCK_JADWAL_RILIS'::character varying)::text, ('CRUD_OFFICER'::character varying)::text, ('RESET_PASSWORD_OFFICER'::character varying)::text, ('REVOKE_SESSION_OFFICER'::character varying)::text, ('NARASI_DRAFT'::character varying)::text, ('NARASI_SUBMIT'::character varying)::text, ('NARASI_APPROVE'::character varying)::text, ('NARASI_REJECT'::character varying)::text, ('INLINE_EDIT_RECORD'::character varying)::text, ('CREATE_RECORD'::character varying)::text, ('DELETE_RECORD'::character varying)::text, ('HARVEST_TRIGGER'::character varying)::text, ('SOURCE_MAPPING_UPDATE'::character varying)::text])))
);


--
-- Name: auth_audit_logs; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.auth_audit_logs (
    id bigint NOT NULL,
    event_type text NOT NULL,
    officer_id text,
    identifier_hash text,
    ip_hash text,
    success boolean DEFAULT false NOT NULL,
    metadata jsonb DEFAULT '{}'::jsonb NOT NULL,
    created_at timestamp with time zone DEFAULT now() NOT NULL
);


--
-- Name: auth_audit_logs_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

ALTER TABLE public.auth_audit_logs ALTER COLUMN id ADD GENERATED ALWAYS AS IDENTITY (
    SEQUENCE NAME public.auth_audit_logs_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: auth_session_versions; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.auth_session_versions (
    officer_id text NOT NULL,
    version integer DEFAULT 1 NOT NULL,
    updated_at timestamp with time zone DEFAULT now() NOT NULL
);


--
-- Name: ba_signatures; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.ba_signatures (
    id text NOT NULL,
    dataset_slug text NOT NULL,
    ba_number text NOT NULL,
    officer_id text NOT NULL,
    officer_name text,
    signed_at timestamp with time zone DEFAULT now() NOT NULL,
    note text
);


--
-- Name: bps_anomaly_overrides; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.bps_anomaly_overrides (
    id bigint NOT NULL,
    source_type character varying(10) NOT NULL,
    id_tabel text,
    kolom_key character varying(64),
    tahun smallint,
    kode_wilayah character varying(16),
    nilai_benar numeric(20,6) NOT NULL,
    alasan text NOT NULL,
    approved_by character varying(120),
    is_active boolean DEFAULT true NOT NULL,
    created_at timestamp with time zone DEFAULT now() NOT NULL,
    updated_at timestamp with time zone DEFAULT now() NOT NULL,
    CONSTRAINT bps_anomaly_overrides_source_type_check CHECK (((source_type)::text = ANY (ARRAY[('bps_web'::character varying)::text, ('simdasi'::character varying)::text])))
);


--
-- Name: TABLE bps_anomaly_overrides; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.bps_anomaly_overrides IS 'Patch anomali nilai BPS/SIMDASI sebagai data yang direview (bukan hardcode) (Phase 49 §3.4).';


--
-- Name: bps_anomaly_overrides_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.bps_anomaly_overrides_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: bps_anomaly_overrides_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.bps_anomaly_overrides_id_seq OWNED BY public.bps_anomaly_overrides.id;


--
-- Name: bps_data; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.bps_data (
    id bigint NOT NULL,
    domain_id character varying(10) NOT NULL,
    var_id bigint NOT NULL,
    vervar_id bigint,
    vervar_label text,
    turvar_id character varying(20),
    turvar_label text,
    th_id bigint NOT NULL,
    th_label text,
    turtahun_id bigint,
    turtahun_label text,
    nilai numeric(20,6),
    fetched_at timestamp with time zone DEFAULT now() NOT NULL
);


--
-- Name: TABLE bps_data; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.bps_data IS 'Landing zone nilai mentah BPS (model=data, decoded); service-only (Phase 49).';


--
-- Name: bps_data_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.bps_data_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: bps_data_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.bps_data_id_seq OWNED BY public.bps_data.id;


--
-- Name: bps_fetch_log; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.bps_fetch_log (
    id bigint NOT NULL,
    source character varying(10) NOT NULL,
    domain_id character varying(10),
    endpoint text NOT NULL,
    params jsonb DEFAULT '{}'::jsonb NOT NULL,
    rows_fetched integer DEFAULT 0 NOT NULL,
    status character varying(12) DEFAULT 'success'::character varying NOT NULL,
    error_message text,
    fetched_at timestamp with time zone DEFAULT now() NOT NULL,
    CONSTRAINT bps_fetch_log_source_check CHECK (((source)::text = ANY (ARRAY[('bps_web'::character varying)::text, ('simdasi'::character varying)::text])))
);


--
-- Name: TABLE bps_fetch_log; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.bps_fetch_log IS 'Audit fetch API BPS/SIMDASI; params TANPA key (key dilarang masuk log) (Phase 49).';


--
-- Name: bps_fetch_log_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.bps_fetch_log_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: bps_fetch_log_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.bps_fetch_log_id_seq OWNED BY public.bps_fetch_log.id;


--
-- Name: bps_tabel_simdasi; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.bps_tabel_simdasi (
    id bigint NOT NULL,
    wilayah_mfd character varying(16) NOT NULL,
    id_tabel text NOT NULL,
    kode_tabel text,
    judul text DEFAULT ''::text NOT NULL,
    judul_en text,
    ketersediaan_tahun smallint[] DEFAULT '{}'::smallint[] NOT NULL,
    latest_update text,
    id_subject text,
    mms_id bigint,
    created_at timestamp with time zone DEFAULT now() NOT NULL,
    updated_at timestamp with time zone DEFAULT now() NOT NULL
);


--
-- Name: TABLE bps_tabel_simdasi; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.bps_tabel_simdasi IS 'Landing zone katalog tabel SIMDASI (id/23); service-only (Phase 49).';


--
-- Name: bps_tabel_simdasi_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.bps_tabel_simdasi_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: bps_tabel_simdasi_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.bps_tabel_simdasi_id_seq OWNED BY public.bps_tabel_simdasi.id;


--
-- Name: bps_variable_mappings; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.bps_variable_mappings (
    id bigint NOT NULL,
    source_type character varying(10) NOT NULL,
    domain_id character varying(10),
    var_id bigint,
    id_tabel text,
    kolom_key character varying(64),
    indicator_id uuid NOT NULL,
    turvar_filter jsonb DEFAULT '{}'::jsonb NOT NULL,
    category_map jsonb DEFAULT '{}'::jsonb NOT NULL,
    multiplier numeric(14,6) DEFAULT 1 NOT NULL,
    unit_override character varying(80),
    row_role character varying(10),
    row_label_filter text,
    fixed_region_code character varying(10),
    force_period_type character varying(20),
    force_period_value smallint,
    mapping_status character varying(20) DEFAULT 'proposed'::character varying NOT NULL,
    confidence numeric(4,3),
    notes text,
    created_at timestamp with time zone DEFAULT now() NOT NULL,
    updated_at timestamp with time zone DEFAULT now() NOT NULL,
    CONSTRAINT bps_variable_mappings_mapping_status_check CHECK (((mapping_status)::text = ANY (ARRAY[('proposed'::character varying)::text, ('approved'::character varying)::text]))),
    CONSTRAINT bps_variable_mappings_row_role_check CHECK (((row_role)::text = ANY (ARRAY[('wilayah'::character varying)::text, ('kategori'::character varying)::text, ('fixed'::character varying)::text]))),
    CONSTRAINT bps_variable_mappings_source_type_check CHECK (((source_type)::text = ANY (ARRAY[('bps_web'::character varying)::text, ('simdasi'::character varying)::text])))
);


--
-- Name: TABLE bps_variable_mappings; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.bps_variable_mappings IS 'Mapping var/tabel BPS → indikator kanonik; approval manual (Phase 49 WS5).';


--
-- Name: bps_variable_mappings_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.bps_variable_mappings_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: bps_variable_mappings_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.bps_variable_mappings_id_seq OWNED BY public.bps_variable_mappings.id;


--
-- Name: bps_variables; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.bps_variables (
    id bigint NOT NULL,
    domain_id character varying(10) NOT NULL,
    var_id bigint NOT NULL,
    title text DEFAULT ''::text NOT NULL,
    sub_id bigint,
    sub_name text,
    unit text,
    def text,
    notes text,
    updated_at_bps timestamp with time zone,
    created_at timestamp with time zone DEFAULT now() NOT NULL,
    updated_at timestamp with time zone DEFAULT now() NOT NULL
);


--
-- Name: TABLE bps_variables; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.bps_variables IS 'Landing zone metadata variabel BPS Web API (model=var); service-only (Phase 49).';


--
-- Name: bps_variables_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.bps_variables_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: bps_variables_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.bps_variables_id_seq OWNED BY public.bps_variables.id;


--
-- Name: bps_verifications; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.bps_verifications (
    id character varying(60) NOT NULL,
    dataset_id character varying(80) NOT NULL,
    dataset_title text NOT NULL,
    quarter_period character varying(30) NOT NULL,
    verified_at timestamp with time zone NOT NULL,
    verified_by_nip character varying(50) NOT NULL,
    verified_by_name character varying(255) NOT NULL,
    status character varying(30) DEFAULT 'pending'::character varying NOT NULL,
    methodology_notes text,
    msind_compliant boolean DEFAULT false NOT NULL,
    sector_classification character varying(160) NOT NULL,
    pdrb_coverage_impact text NOT NULL,
    created_at timestamp with time zone DEFAULT now()
);


--
-- Name: categories; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.categories (
    id uuid DEFAULT extensions.uuid_generate_v4() NOT NULL,
    dataset_id uuid NOT NULL,
    code character varying(50) NOT NULL,
    name character varying(150) NOT NULL,
    order_index integer DEFAULT 0 NOT NULL,
    created_at timestamp with time zone DEFAULT now(),
    description text,
    updated_at timestamp with time zone DEFAULT now()
);


--
-- Name: data_record_conflicts; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.data_record_conflicts (
    id bigint NOT NULL,
    indicator_id uuid NOT NULL,
    region_code character varying(10) NOT NULL,
    year smallint NOT NULL,
    category_id uuid,
    "values" jsonb DEFAULT '[]'::jsonb NOT NULL,
    status character varying(20) DEFAULT 'open'::character varying NOT NULL,
    created_at timestamp with time zone DEFAULT now() NOT NULL
);


--
-- Name: data_record_conflicts_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.data_record_conflicts_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: data_record_conflicts_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.data_record_conflicts_id_seq OWNED BY public.data_record_conflicts.id;


--
-- Name: data_records; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.data_records (
    id bigint NOT NULL,
    dataset_id uuid NOT NULL,
    region_code character varying(10) NOT NULL,
    category_id uuid,
    year smallint NOT NULL,
    period_type character varying(20) DEFAULT 'tahunan'::character varying NOT NULL,
    period_value smallint,
    period_label character varying(30) NOT NULL,
    value numeric(18,4) NOT NULL,
    status character varying(30) DEFAULT 'final'::character varying,
    note text,
    created_at timestamp with time zone DEFAULT now(),
    source character varying(20) DEFAULT 'excel'::character varying NOT NULL,
    validation_status character varying(20) DEFAULT 'passed'::character varying NOT NULL,
    indicator_id uuid,
    mapping_id bigint,
    source_url text,
    source_resource_id text,
    fetched_at timestamp with time zone,
    harvest_run_id uuid,
    bps_mapping_id bigint,
    updated_at timestamp with time zone DEFAULT now(),
    updated_by character varying(50),
    CONSTRAINT data_records_source_check CHECK (((source)::text = ANY (ARRAY[('excel'::character varying)::text, ('harvest'::character varying)::text, ('api'::character varying)::text, ('manual'::character varying)::text, ('bps_web'::character varying)::text, ('simdasi'::character varying)::text])))
);


--
-- Name: data_records_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.data_records_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: data_records_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.data_records_id_seq OWNED BY public.data_records.id;


--
-- Name: data_verifikasi_log; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.data_verifikasi_log (
    id uuid DEFAULT extensions.uuid_generate_v4() NOT NULL,
    dataset_id uuid,
    dataset_slug character varying(300),
    kode_rel character varying(20),
    dari_status character varying(40),
    ke_status character varying(40) NOT NULL,
    actor_id character varying(50),
    actor_name character varying(255) NOT NULL,
    actor_nip character varying(50),
    actor_role character varying(50),
    catatan_pemeriksa text,
    verified_at timestamp with time zone DEFAULT now() NOT NULL
);


--
-- Name: dataset_indicators; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.dataset_indicators (
    id bigint NOT NULL,
    dataset_id uuid NOT NULL,
    resource_id uuid,
    indicator_id uuid NOT NULL,
    column_ref text,
    role character varying(20) DEFAULT 'primary'::character varying NOT NULL,
    year_source character varying(20) DEFAULT 'title'::character varying NOT NULL,
    year_value smallint,
    multiplier numeric(12,6) DEFAULT 1 NOT NULL,
    filter_json jsonb DEFAULT '{}'::jsonb NOT NULL,
    confidence numeric(4,3),
    mapping_status character varying(20) DEFAULT 'proposed'::character varying NOT NULL,
    notes text,
    created_at timestamp with time zone DEFAULT now() NOT NULL
);


--
-- Name: TABLE dataset_indicators; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.dataset_indicators IS 'Mapping dataset/resource CKAN ke indikator; satu dataset bisa multi-indikator.';


--
-- Name: dataset_indicators_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.dataset_indicators_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: dataset_indicators_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.dataset_indicators_id_seq OWNED BY public.dataset_indicators.id;


--
-- Name: dataset_insights; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.dataset_insights (
    id uuid DEFAULT extensions.uuid_generate_v4() NOT NULL,
    dataset_id uuid NOT NULL,
    region_code character varying(10),
    headline character varying(400) NOT NULL,
    narrative_body text NOT NULL,
    review_status character varying(30) DEFAULT 'published'::character varying,
    generated_at timestamp with time zone DEFAULT now(),
    updated_at timestamp with time zone DEFAULT now()
);


--
-- Name: dataset_metadata_sdi; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.dataset_metadata_sdi (
    id uuid DEFAULT extensions.uuid_generate_v4() NOT NULL,
    dataset_id uuid NOT NULL,
    concept text NOT NULL,
    definition text NOT NULL,
    interpretation text NOT NULL,
    calculation_method text NOT NULL,
    measure character varying(100) NOT NULL,
    update_frequency character varying(100) NOT NULL,
    access_level character varying(50) DEFAULT 'Publik'::character varying NOT NULL,
    created_at timestamp with time zone DEFAULT now(),
    updated_at timestamp with time zone DEFAULT now()
);


--
-- Name: dataset_region_mappings; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.dataset_region_mappings (
    id bigint NOT NULL,
    dataset_id uuid NOT NULL,
    source_label text NOT NULL,
    source_code character varying(20),
    region_code character varying(10) NOT NULL,
    confidence numeric(4,3),
    mapping_status character varying(20) DEFAULT 'proposed'::character varying NOT NULL,
    notes text,
    created_at timestamp with time zone DEFAULT now() NOT NULL
);


--
-- Name: dataset_region_mappings_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.dataset_region_mappings_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: dataset_region_mappings_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.dataset_region_mappings_id_seq OWNED BY public.dataset_region_mappings.id;


--
-- Name: dataset_resources; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.dataset_resources (
    id uuid DEFAULT extensions.uuid_generate_v4() NOT NULL,
    dataset_id uuid NOT NULL,
    title character varying(300) NOT NULL,
    format character varying(20) NOT NULL,
    file_url text NOT NULL,
    file_size_bytes bigint,
    mime_type character varying(100),
    document_number character varying(150),
    document_year smallint,
    description text,
    download_count integer DEFAULT 0,
    created_at timestamp with time zone DEFAULT now(),
    updated_at timestamp with time zone DEFAULT now(),
    checksum_sha256 character varying(64),
    versi integer DEFAULT 1 NOT NULL,
    is_active boolean DEFAULT true NOT NULL,
    sort_order integer DEFAULT 0 NOT NULL
);


--
-- Name: datasets; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.datasets (
    id uuid DEFAULT extensions.uuid_generate_v4() NOT NULL,
    organization_id uuid NOT NULL,
    topic_id uuid NOT NULL,
    title character varying(300) NOT NULL,
    slug character varying(300) NOT NULL,
    description text,
    unit character varying(100) NOT NULL,
    data_type character varying(50) DEFAULT 'Numerik Kontinu'::character varying NOT NULL,
    frequency character varying(50) DEFAULT 'tahunan'::character varying NOT NULL,
    polarity character varying(20) DEFAULT 'positive'::character varying NOT NULL,
    has_categories boolean DEFAULT false NOT NULL,
    is_featured boolean DEFAULT false NOT NULL,
    created_at timestamp with time zone DEFAULT now(),
    updated_at timestamp with time zone DEFAULT now(),
    narasi_aktif_id uuid,
    nature public.dataset_nature DEFAULT 'STATISTICAL_TIMESERIES'::public.dataset_nature NOT NULL,
    schema_definition jsonb,
    search_vector tsvector,
    lifecycle_status character varying(30) DEFAULT 'published'::character varying NOT NULL,
    keterbukaan character varying(30) DEFAULT 'terbuka'::character varying NOT NULL,
    lisensi character varying(60) DEFAULT 'CC-BY-4.0'::character varying NOT NULL,
    aggregation_method character varying(30),
    indicator_id uuid,
    alias_slugs text[] DEFAULT '{}'::text[] NOT NULL,
    archived_at timestamp with time zone,
    archived_by character varying(50),
    presentation_config jsonb,
    CONSTRAINT datasets_aggregation_method_check CHECK (((aggregation_method IS NULL) OR ((aggregation_method)::text = ANY (ARRAY[('sum'::character varying)::text, ('mean'::character varying)::text, ('weighted_mean'::character varying)::text, ('province_only'::character varying)::text, ('none'::character varying)::text])))),
    CONSTRAINT datasets_keterbukaan_check CHECK (((keterbukaan)::text = ANY (ARRAY[('terbuka'::character varying)::text, ('terbatas'::character varying)::text, ('dikecualikan'::character varying)::text]))),
    CONSTRAINT datasets_lifecycle_status_check CHECK (((lifecycle_status)::text = ANY (ARRAY[('draft'::character varying)::text, ('verifikasi_walidata'::character varying)::text, ('published'::character varying)::text, ('archived'::character varying)::text])))
);


--
-- Name: COLUMN datasets.aggregation_method; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.datasets.aggregation_method IS 'sum | mean | weighted_mean | province_only | none; null = perilaku lama.';


--
-- Name: directory_items; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.directory_items (
    id uuid DEFAULT extensions.uuid_generate_v4() NOT NULL,
    dataset_id uuid NOT NULL,
    region_code character varying(10),
    code character varying(100),
    name character varying(300) NOT NULL,
    category character varying(150),
    address text,
    phone character varying(100),
    email character varying(150),
    website_url text,
    pic_name character varying(150),
    latitude numeric(10,6),
    longitude numeric(10,6),
    properties jsonb DEFAULT '{}'::jsonb,
    status character varying(50) DEFAULT 'aktif'::character varying,
    order_index integer DEFAULT 0,
    created_at timestamp with time zone DEFAULT now(),
    updated_at timestamp with time zone DEFAULT now(),
    updated_by character varying(50)
);


--
-- Name: harvest_resources; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.harvest_resources (
    id uuid DEFAULT gen_random_uuid() NOT NULL,
    package_id text NOT NULL,
    resource_id text NOT NULL,
    dataset_id uuid,
    title text,
    format character varying(20),
    url text NOT NULL,
    size_bytes bigint,
    checksum text,
    download_status character varying(20) DEFAULT 'pending'::character varying NOT NULL,
    parse_status character varying(20) DEFAULT 'pending'::character varying NOT NULL,
    profile jsonb DEFAULT '{}'::jsonb NOT NULL,
    confidence numeric(4,3),
    last_error text,
    fetched_at timestamp with time zone,
    created_at timestamp with time zone DEFAULT now() NOT NULL
);


--
-- Name: TABLE harvest_resources; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.harvest_resources IS 'Inventory resource CKAN untuk pipeline harvest; service-only.';


--
-- Name: harvest_runs; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.harvest_runs (
    id uuid DEFAULT extensions.uuid_generate_v4() NOT NULL,
    source_kind character varying(40) NOT NULL,
    run_label character varying(120),
    started_at timestamp with time zone DEFAULT now() NOT NULL,
    finished_at timestamp with time zone,
    rows_upserted integer DEFAULT 0 NOT NULL,
    status character varying(20) DEFAULT 'berjalan'::character varying NOT NULL,
    note text,
    detail jsonb DEFAULT '{}'::jsonb NOT NULL,
    triggered_by character varying(100),
    rows_fetched integer DEFAULT 0 NOT NULL,
    rows_skipped integer DEFAULT 0 NOT NULL,
    error_message text
);


--
-- Name: harvest_staging; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.harvest_staging (
    id bigint NOT NULL,
    run_id uuid,
    source_kind character varying(40) NOT NULL,
    source_key character varying(300) NOT NULL,
    payload jsonb DEFAULT '{}'::jsonb NOT NULL,
    fetched_at timestamp with time zone DEFAULT now() NOT NULL
);


--
-- Name: harvest_staging_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.harvest_staging_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: harvest_staging_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.harvest_staging_id_seq OWNED BY public.harvest_staging.id;


--
-- Name: import_logs; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.import_logs (
    id uuid DEFAULT extensions.uuid_generate_v4() NOT NULL,
    dataset_id uuid,
    filename character varying(255) NOT NULL,
    total_rows integer DEFAULT 0 NOT NULL,
    inserted_rows integer DEFAULT 0 NOT NULL,
    conflict_rows integer DEFAULT 0 NOT NULL,
    uploaded_by character varying(255) DEFAULT 'Admin Walidata'::character varying,
    created_at timestamp with time zone DEFAULT now(),
    actor_id character varying(50),
    actor_nip character varying(50),
    actor_role character varying(50),
    invalid_rows integer DEFAULT 0 NOT NULL,
    status character varying(20) DEFAULT 'success'::character varying NOT NULL,
    error_summary jsonb DEFAULT '[]'::jsonb NOT NULL,
    verification_status character varying(30) DEFAULT 'pending_review'::character varying,
    CONSTRAINT import_logs_status_check CHECK (((status)::text = ANY (ARRAY[('success'::character varying)::text, ('partial'::character varying)::text, ('failed'::character varying)::text]))),
    CONSTRAINT import_logs_verification_status_check CHECK (((verification_status IS NULL) OR ((verification_status)::text = ANY (ARRAY[('verified'::character varying)::text, ('pending_review'::character varying)::text, ('rejected'::character varying)::text]))))
);


--
-- Name: indicator_aliases; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.indicator_aliases (
    id bigint NOT NULL,
    indicator_id uuid NOT NULL,
    alias text NOT NULL,
    normalized_alias text NOT NULL,
    source text,
    created_at timestamp with time zone DEFAULT now() NOT NULL
);


--
-- Name: indicator_aliases_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.indicator_aliases_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: indicator_aliases_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.indicator_aliases_id_seq OWNED BY public.indicator_aliases.id;


--
-- Name: indicator_categories; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.indicator_categories (
    id uuid DEFAULT gen_random_uuid() NOT NULL,
    indicator_id uuid NOT NULL,
    code character varying(50) NOT NULL,
    name character varying(150) NOT NULL,
    parent_id uuid,
    created_at timestamp with time zone DEFAULT now() NOT NULL
);


--
-- Name: indicators; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.indicators (
    id uuid DEFAULT gen_random_uuid() NOT NULL,
    slug character varying(180) NOT NULL,
    name character varying(250) NOT NULL,
    parent_id uuid,
    sector character varying(30) NOT NULL,
    topic_id uuid,
    definition text,
    unit character varying(80) NOT NULL,
    frequency character varying(30) DEFAULT 'tahunan'::character varying NOT NULL,
    aggregation_method character varying(30) DEFAULT 'none'::character varying NOT NULL,
    priority smallint DEFAULT 100 NOT NULL,
    is_active boolean DEFAULT true NOT NULL,
    created_at timestamp with time zone DEFAULT now() NOT NULL,
    updated_at timestamp with time zone DEFAULT now() NOT NULL,
    expected_min numeric(18,4),
    expected_max numeric(18,4),
    CONSTRAINT indicators_aggregation_method_check CHECK (((aggregation_method)::text = ANY (ARRAY[('sum'::character varying)::text, ('mean'::character varying)::text, ('weighted_mean'::character varying)::text, ('province_only'::character varying)::text, ('none'::character varying)::text]))),
    CONSTRAINT indicators_sector_check CHECK (((sector)::text = ANY (ARRAY[('kesehatan'::character varying)::text, ('pendidikan'::character varying)::text, ('pertanian'::character varying)::text, ('lainnya'::character varying)::text])))
);


--
-- Name: TABLE indicators; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.indicators IS 'Master indikator kanonik; judul publik tanpa periode. Dataset asli menjadi sumber/provenance.';


--
-- Name: COLUMN indicators.expected_min; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.indicators.expected_min IS 'Batas bawah wajar nilai indikator (nullable); loader menandai needs_review bila keluar rentang (Phase 49 §3.4).';


--
-- Name: COLUMN indicators.expected_max; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.indicators.expected_max IS 'Batas atas wajar nilai indikator (nullable); APK >100% adalah sah (maks ~130%) — jangan pakai 100.';


--
-- Name: indicator_observations; Type: VIEW; Schema: public; Owner: -
--

CREATE VIEW public.indicator_observations WITH (security_invoker='true') AS
 SELECT DISTINCT ON (dr.indicator_id, dr.region_code, dr.year, dr.category_id) dr.indicator_id,
    i.slug AS indicator_slug,
    i.name AS indicator_name,
    i.unit,
    dr.region_code,
    dr.year,
    dr.category_id,
    dr.value,
    dr.status AS data_status,
    dr.dataset_id,
    dr.source,
    dr.source_url,
    dr.fetched_at
   FROM (public.data_records dr
     JOIN public.indicators i ON ((i.id = dr.indicator_id)))
  WHERE (dr.indicator_id IS NOT NULL)
  ORDER BY dr.indicator_id, dr.region_code, dr.year, dr.category_id,
        CASE dr.source
            WHEN 'manual'::text THEN 1
            WHEN 'bps_web'::text THEN 2
            WHEN 'simdasi'::text THEN 3
            WHEN 'api'::text THEN 4
            WHEN 'harvest'::text THEN 5
            ELSE 6
        END, dr.fetched_at DESC NULLS LAST;


--
-- Name: VIEW indicator_observations; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON VIEW public.indicator_observations IS 'Lapis kanonik: satu observasi per indikator x wilayah x tahun x kategori, dedup per prioritas sumber.';


--
-- Name: indicator_quality; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.indicator_quality (
    id bigint NOT NULL,
    slug text NOT NULL,
    indicator_id uuid,
    tier character varying(2) NOT NULL,
    tier_reasons jsonb DEFAULT '[]'::jsonb NOT NULL,
    records integer DEFAULT 0 NOT NULL,
    years integer DEFAULT 0 NOT NULL,
    latest_year integer,
    staleness integer,
    coverage numeric(5,4),
    needs_review_count integer DEFAULT 0 NOT NULL,
    consistency_worst numeric(8,4),
    percent_violations integer DEFAULT 0 NOT NULL,
    computed_at timestamp with time zone DEFAULT now() NOT NULL,
    updated_at timestamp with time zone DEFAULT now() NOT NULL,
    CONSTRAINT indicator_quality_tier_check CHECK (((tier)::text = ANY (ARRAY[('A'::character varying)::text, ('B'::character varying)::text, ('C'::character varying)::text, ('D'::character varying)::text])))
);


--
-- Name: TABLE indicator_quality; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.indicator_quality IS 'Snapshot tiering kualitas indikator (Phase 51) — dihitung sistem dari data_records; publik read-only.';


--
-- Name: COLUMN indicator_quality.indicator_id; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON COLUMN public.indicator_quality.indicator_id IS 'Kanonical join ke datasets.indicator_id (diisi db:quality-refresh) — Phase 51 §2.3.';


--
-- Name: indicator_quality_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.indicator_quality_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: indicator_quality_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.indicator_quality_id_seq OWNED BY public.indicator_quality.id;


--
-- Name: indicator_sources; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.indicator_sources (
    id bigint NOT NULL,
    dataset_id uuid NOT NULL,
    indicator_id uuid NOT NULL,
    package_id text NOT NULL,
    package_title text,
    package_slug text,
    resource_id text,
    resource_title text,
    source_url text,
    confidence numeric(4,3),
    mapping_status character varying(20) DEFAULT 'proposed'::character varying NOT NULL,
    notes text,
    created_at timestamp with time zone DEFAULT now() NOT NULL
);


--
-- Name: TABLE indicator_sources; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.indicator_sources IS 'Provenance paket/resource CKAN asli untuk setiap indikator; publik hanya melihat yang approved.';


--
-- Name: indicator_sources_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.indicator_sources_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: indicator_sources_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.indicator_sources_id_seq OWNED BY public.indicator_sources.id;


--
-- Name: indicator_targets; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.indicator_targets (
    id uuid DEFAULT extensions.uuid_generate_v4() NOT NULL,
    dataset_id uuid NOT NULL,
    year smallint NOT NULL,
    target_value numeric(18,4) NOT NULL,
    ik_type character varying(20) DEFAULT 'IKU'::character varying NOT NULL,
    tolerance_percent numeric(5,2) DEFAULT 10.00,
    opd_obstacle_note text,
    completeness_percent numeric(5,2) DEFAULT 100.00,
    is_simulated boolean DEFAULT false,
    created_at timestamp with time zone DEFAULT now(),
    achievement_status character varying(30),
    notes text,
    updated_at timestamp with time zone DEFAULT now(),
    CONSTRAINT indicator_targets_ik_type_check CHECK (((ik_type)::text = ANY (ARRAY[('IKU'::character varying)::text, ('IKD'::character varying)::text, ('IKK'::character varying)::text])))
);


--
-- Name: jadwal_rilis_opd; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.jadwal_rilis_opd (
    id bigint NOT NULL,
    kode_opd character varying(120) NOT NULL,
    producer_name character varying(255) NOT NULL,
    title text NOT NULL,
    schedule_raw text DEFAULT ''::text NOT NULL,
    release_months jsonb DEFAULT '[]'::jsonb NOT NULL,
    schedule_status character varying(20) DEFAULT 'unspecified'::character varying NOT NULL,
    periodicity character varying(80) DEFAULT ''::character varying NOT NULL,
    unit character varying(120) DEFAULT ''::character varying NOT NULL,
    classification character varying(60) DEFAULT ''::character varying NOT NULL,
    sector character varying(160) DEFAULT ''::character varying NOT NULL,
    definition text DEFAULT ''::text NOT NULL,
    concept text DEFAULT ''::text NOT NULL,
    catalog_slug character varying(300),
    catalog_score numeric(5,3),
    source_refs jsonb DEFAULT '{}'::jsonb NOT NULL,
    tahun_target smallint,
    periode_target character varying(60),
    batas_setor date,
    status_kepatuhan character varying(30),
    kode_rel character varying(20),
    synced_at timestamp with time zone DEFAULT now() NOT NULL,
    source character varying(20) DEFAULT 'etl_excel'::character varying NOT NULL,
    is_locked_manual boolean DEFAULT false NOT NULL,
    catalog_dataset_id uuid,
    catatan_admin text,
    updated_at timestamp with time zone DEFAULT now() NOT NULL,
    updated_by character varying(50),
    CONSTRAINT jadwal_rilis_source_check CHECK (((source)::text = ANY (ARRAY[('etl_excel'::character varying)::text, ('manual_admin'::character varying)::text, ('hybrid'::character varying)::text]))),
    CONSTRAINT jadwal_schedule_status_check CHECK (((schedule_status)::text = ANY (ARRAY[('explicit'::character varying)::text, ('text-only'::character varying)::text, ('unspecified'::character varying)::text]))),
    CONSTRAINT jadwal_status_kepatuhan_check CHECK (((status_kepatuhan)::text = ANY (ARRAY[('menunggu'::character varying)::text, ('tepat_waktu'::character varying)::text, ('terlambat'::character varying)::text, ('selesai'::character varying)::text])))
);


--
-- Name: jadwal_rilis_opd_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.jadwal_rilis_opd_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: jadwal_rilis_opd_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.jadwal_rilis_opd_id_seq OWNED BY public.jadwal_rilis_opd.id;


--
-- Name: login_attempts; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.login_attempts (
    bucket_key text NOT NULL,
    failed_count integer DEFAULT 0 NOT NULL,
    first_failed_at timestamp with time zone DEFAULT now() NOT NULL,
    last_failed_at timestamp with time zone DEFAULT now() NOT NULL,
    locked_until timestamp with time zone
);


--
-- Name: narasi_versi; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.narasi_versi (
    id uuid DEFAULT extensions.uuid_generate_v4() NOT NULL,
    dataset_id uuid NOT NULL,
    region_code character varying(10),
    versi integer DEFAULT 1 NOT NULL,
    headline character varying(400) NOT NULL,
    narrative_body text NOT NULL,
    status character varying(30) DEFAULT 'draft'::character varying NOT NULL,
    author_name character varying(255) DEFAULT 'Editor'::character varying NOT NULL,
    author_role character varying(50),
    source character varying(30) DEFAULT 'manual_editor'::character varying NOT NULL,
    ai_provider character varying(50),
    ai_model character varying(100),
    prompt_version character varying(50),
    catatan_review text,
    reviewed_by_name character varying(255),
    reviewed_at timestamp with time zone,
    created_at timestamp with time zone DEFAULT now() NOT NULL,
    updated_at timestamp with time zone DEFAULT now() NOT NULL,
    author_id text,
    CONSTRAINT narasi_versi_status_check CHECK (((status)::text = ANY (ARRAY[('draft'::character varying)::text, ('pending_review'::character varying)::text, ('approved'::character varying)::text, ('rejected'::character varying)::text])))
);


--
-- Name: officer_profiles; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.officer_profiles (
    id character varying(50) NOT NULL,
    name character varying(255) NOT NULL,
    nip character varying(50) NOT NULL,
    role character varying(50) NOT NULL,
    role_title character varying(150),
    is_dual_role boolean DEFAULT false,
    dual_role_description text,
    organization_name character varying(255) NOT NULL,
    organization_slug character varying(100) NOT NULL,
    email character varying(255) NOT NULL,
    avatar_url text,
    created_at timestamp with time zone DEFAULT now(),
    updated_at timestamp with time zone DEFAULT now(),
    password_hash character varying(255),
    is_active boolean DEFAULT true NOT NULL,
    kode_opd character varying(120),
    last_login_at timestamp with time zone,
    password_updated_at timestamp with time zone,
    CONSTRAINT officer_profiles_role_check CHECK (((role)::text = ANY (ARRAY[('walidata_diskominfo'::character varying)::text, ('koordinator_bapperida'::character varying)::text, ('admin_opd'::character varying)::text, ('pembina_bps'::character varying)::text, ('superadmin'::character varying)::text])))
);


--
-- Name: organizations; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.organizations (
    id uuid DEFAULT extensions.uuid_generate_v4() NOT NULL,
    name character varying(255) NOT NULL,
    slug character varying(255) NOT NULL,
    category character varying(100) DEFAULT 'Organisasi Perangkat Daerah'::character varying,
    logo_url text,
    contact_email character varying(255),
    website_url text,
    created_at timestamp with time zone DEFAULT now(),
    updated_at timestamp with time zone DEFAULT now(),
    kode_opd character varying(120),
    peran character varying(20) DEFAULT 'produsen_data'::character varying NOT NULL,
    pic_nama character varying(150),
    pic_kontak character varying(150),
    is_active boolean DEFAULT true NOT NULL,
    alias_names text[] DEFAULT '{}'::text[] NOT NULL,
    merged_into_id uuid,
    merged_at timestamp with time zone,
    merged_by character varying(50),
    is_test_org boolean DEFAULT false NOT NULL,
    CONSTRAINT organizations_no_self_merge_check CHECK (((merged_into_id IS NULL) OR (merged_into_id <> id))),
    CONSTRAINT organizations_peran_check CHECK (((peran)::text = ANY (ARRAY[('produsen_data'::character varying)::text, ('walidata'::character varying)::text, ('pembina_data'::character varying)::text])))
);


--
-- Name: promotion_tickets; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.promotion_tickets (
    id character varying(60) NOT NULL,
    dataset_id character varying(80) NOT NULL,
    dataset_title text NOT NULL,
    organization_name character varying(255) NOT NULL,
    organization_slug character varying(100) NOT NULL,
    target_year smallint NOT NULL,
    submitted_by_name character varying(255) NOT NULL,
    submitted_by_nip character varying(50) NOT NULL,
    submitted_at timestamp with time zone NOT NULL,
    current_status character varying(30) NOT NULL,
    requested_status character varying(30) DEFAULT 'final_public'::character varying NOT NULL,
    review_status character varying(30) DEFAULT 'pending_review'::character varying NOT NULL,
    sdi_checklist jsonb DEFAULT '{}'::jsonb NOT NULL,
    walidata_reviewer_name character varying(255),
    walidata_reviewer_nip character varying(50),
    reviewed_at timestamp with time zone,
    review_notes text,
    summary_observations_count integer,
    created_at timestamp with time zone DEFAULT now()
);


--
-- Name: record_revisions; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.record_revisions (
    id bigint NOT NULL,
    record_id bigint NOT NULL,
    dataset_id uuid NOT NULL,
    old_value numeric(18,4),
    new_value numeric(18,4) NOT NULL,
    changed_by character varying(255) NOT NULL,
    reason_note text,
    created_at timestamp with time zone DEFAULT now(),
    actor_id character varying(50),
    actor_nip character varying(50),
    old_status character varying(30),
    new_status character varying(30),
    region_code character varying(10),
    year smallint,
    period_type character varying(20),
    period_value smallint
);


--
-- Name: record_revisions_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.record_revisions_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: record_revisions_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.record_revisions_id_seq OWNED BY public.record_revisions.id;


--
-- Name: region_aliases; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.region_aliases (
    id bigint NOT NULL,
    region_code character varying(10) NOT NULL,
    alias text NOT NULL,
    normalized_alias text NOT NULL,
    source text,
    created_at timestamp with time zone DEFAULT now() NOT NULL
);


--
-- Name: region_aliases_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.region_aliases_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: region_aliases_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.region_aliases_id_seq OWNED BY public.region_aliases.id;


--
-- Name: regions; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.regions (
    code character varying(10) NOT NULL,
    name character varying(150) NOT NULL,
    type character varying(20) DEFAULT 'kabupaten'::character varying NOT NULL,
    latitude numeric(10,6),
    longitude numeric(10,6),
    created_at timestamp with time zone DEFAULT now(),
    parent_code character varying(10),
    level character varying(20) DEFAULT 'kabupaten'::character varying,
    code_bps character varying(10),
    code_kemendagri character varying(20),
    name_kemendagri character varying(150),
    slug character varying(200),
    is_active boolean DEFAULT true NOT NULL,
    valid_from date,
    valid_to date,
    source_version character varying(80),
    metadata jsonb DEFAULT '{}'::jsonb NOT NULL,
    zona character varying(30),
    ibukota character varying(100),
    kode_svg character varying(10),
    updated_at timestamp with time zone DEFAULT now(),
    CONSTRAINT regions_level_check CHECK (((level)::text = ANY (ARRAY[('provinsi'::character varying)::text, ('kabupaten'::character varying)::text, ('kota'::character varying)::text, ('kecamatan'::character varying)::text, ('desa'::character varying)::text, ('kelurahan'::character varying)::text]))),
    CONSTRAINT regions_type_check CHECK (((type)::text = ANY (ARRAY[('provinsi'::character varying)::text, ('kabupaten'::character varying)::text, ('kota'::character varying)::text, ('kecamatan'::character varying)::text, ('desa'::character varying)::text, ('kelurahan'::character varying)::text])))
);


--
-- Name: sakip_theme_taggings; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.sakip_theme_taggings (
    id character varying(60) NOT NULL,
    dataset_id character varying(80) NOT NULL,
    subactivity_id character varying(80) NOT NULL,
    fiscal_year smallint NOT NULL,
    contribution_weight_pct numeric(5,2) NOT NULL,
    intervention_nature character varying(20) NOT NULL,
    time_lag_horizon character varying(30) NOT NULL,
    tagged_by_name character varying(255) NOT NULL,
    tagged_by_nip character varying(50) NOT NULL,
    tagged_at timestamp with time zone NOT NULL,
    notes text,
    created_at timestamp with time zone DEFAULT now(),
    CONSTRAINT sakip_theme_taggings_contribution_weight_pct_check CHECK (((contribution_weight_pct >= (0)::numeric) AND (contribution_weight_pct <= (100)::numeric)))
);


--
-- Name: simdasi_data; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.simdasi_data (
    id bigint NOT NULL,
    wilayah_mfd_induk character varying(16) NOT NULL,
    id_tabel text NOT NULL,
    tahun smallint NOT NULL,
    kolom_key character varying(64) NOT NULL,
    kolom_nama text DEFAULT ''::text NOT NULL,
    satuan text,
    unit_multiplier numeric(18,6),
    row_label text DEFAULT ''::text NOT NULL,
    kode_wilayah character varying(16),
    value_raw text,
    nilai numeric(20,6),
    value_code text,
    fetched_at timestamp with time zone DEFAULT now() NOT NULL
);


--
-- Name: TABLE simdasi_data; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.simdasi_data IS 'Landing zone nilai tabel SIMDASI (id/25) per kolom×baris; service-only (Phase 49).';


--
-- Name: simdasi_data_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.simdasi_data_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: simdasi_data_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.simdasi_data_id_seq OWNED BY public.simdasi_data.id;


--
-- Name: source_mappings; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.source_mappings (
    id bigint NOT NULL,
    source_kind character varying(40) NOT NULL,
    source_key character varying(300) NOT NULL,
    target_kind character varying(40) NOT NULL,
    target_ref character varying(300) NOT NULL,
    role_dimensi character varying(20) DEFAULT 'direct'::character varying NOT NULL,
    nilai_multiplier numeric(12,6) DEFAULT 1 NOT NULL,
    filter_json jsonb DEFAULT '{}'::jsonb NOT NULL,
    is_active boolean DEFAULT true NOT NULL,
    notes text,
    created_at timestamp with time zone DEFAULT now() NOT NULL,
    updated_at timestamp with time zone DEFAULT now() NOT NULL
);


--
-- Name: source_mappings_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.source_mappings_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: source_mappings_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.source_mappings_id_seq OWNED BY public.source_mappings.id;


--
-- Name: spatial_layers; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.spatial_layers (
    id uuid DEFAULT extensions.uuid_generate_v4() NOT NULL,
    dataset_id uuid,
    layer_name character varying(200) NOT NULL,
    geometry_type character varying(50) NOT NULL,
    geojson_url text,
    bbox jsonb,
    attribute_schema jsonb,
    created_at timestamp with time zone DEFAULT now(),
    region_code character varying(10),
    layer_scope character varying(30) DEFAULT 'dataset'::character varying NOT NULL,
    source_version character varying(60),
    srid integer DEFAULT 4326 NOT NULL,
    is_active boolean DEFAULT true NOT NULL,
    updated_at timestamp with time zone DEFAULT now(),
    CONSTRAINT spatial_layers_scope_check CHECK (((layer_scope)::text = ANY (ARRAY[('dataset'::character varying)::text, ('region_boundary'::character varying)::text, ('thematic'::character varying)::text]))),
    CONSTRAINT spatial_layers_target_check CHECK (((dataset_id IS NOT NULL) OR (((layer_scope)::text = 'region_boundary'::text) AND (region_code IS NOT NULL))))
);


--
-- Name: topics; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.topics (
    id uuid DEFAULT extensions.uuid_generate_v4() NOT NULL,
    name character varying(255) NOT NULL,
    slug character varying(255) NOT NULL,
    icon character varying(50) DEFAULT 'folder'::character varying NOT NULL,
    description text,
    created_at timestamp with time zone DEFAULT now(),
    sort_order integer DEFAULT 0 NOT NULL,
    is_active boolean DEFAULT true NOT NULL,
    updated_at timestamp with time zone DEFAULT now() NOT NULL
);


--
-- Name: bps_anomaly_overrides id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.bps_anomaly_overrides ALTER COLUMN id SET DEFAULT nextval('public.bps_anomaly_overrides_id_seq'::regclass);


--
-- Name: bps_data id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.bps_data ALTER COLUMN id SET DEFAULT nextval('public.bps_data_id_seq'::regclass);


--
-- Name: bps_fetch_log id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.bps_fetch_log ALTER COLUMN id SET DEFAULT nextval('public.bps_fetch_log_id_seq'::regclass);


--
-- Name: bps_tabel_simdasi id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.bps_tabel_simdasi ALTER COLUMN id SET DEFAULT nextval('public.bps_tabel_simdasi_id_seq'::regclass);


--
-- Name: bps_variable_mappings id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.bps_variable_mappings ALTER COLUMN id SET DEFAULT nextval('public.bps_variable_mappings_id_seq'::regclass);


--
-- Name: bps_variables id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.bps_variables ALTER COLUMN id SET DEFAULT nextval('public.bps_variables_id_seq'::regclass);


--
-- Name: data_record_conflicts id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.data_record_conflicts ALTER COLUMN id SET DEFAULT nextval('public.data_record_conflicts_id_seq'::regclass);


--
-- Name: data_records id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.data_records ALTER COLUMN id SET DEFAULT nextval('public.data_records_id_seq'::regclass);


--
-- Name: dataset_indicators id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.dataset_indicators ALTER COLUMN id SET DEFAULT nextval('public.dataset_indicators_id_seq'::regclass);


--
-- Name: dataset_region_mappings id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.dataset_region_mappings ALTER COLUMN id SET DEFAULT nextval('public.dataset_region_mappings_id_seq'::regclass);


--
-- Name: harvest_staging id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.harvest_staging ALTER COLUMN id SET DEFAULT nextval('public.harvest_staging_id_seq'::regclass);


--
-- Name: indicator_aliases id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.indicator_aliases ALTER COLUMN id SET DEFAULT nextval('public.indicator_aliases_id_seq'::regclass);


--
-- Name: indicator_quality id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.indicator_quality ALTER COLUMN id SET DEFAULT nextval('public.indicator_quality_id_seq'::regclass);


--
-- Name: indicator_sources id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.indicator_sources ALTER COLUMN id SET DEFAULT nextval('public.indicator_sources_id_seq'::regclass);


--
-- Name: jadwal_rilis_opd id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.jadwal_rilis_opd ALTER COLUMN id SET DEFAULT nextval('public.jadwal_rilis_opd_id_seq'::regclass);


--
-- Name: record_revisions id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.record_revisions ALTER COLUMN id SET DEFAULT nextval('public.record_revisions_id_seq'::regclass);


--
-- Name: region_aliases id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.region_aliases ALTER COLUMN id SET DEFAULT nextval('public.region_aliases_id_seq'::regclass);


--
-- Name: simdasi_data id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.simdasi_data ALTER COLUMN id SET DEFAULT nextval('public.simdasi_data_id_seq'::regclass);


--
-- Name: source_mappings id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.source_mappings ALTER COLUMN id SET DEFAULT nextval('public.source_mappings_id_seq'::regclass);


--
-- Name: audit_logs audit_logs_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.audit_logs
    ADD CONSTRAINT audit_logs_pkey PRIMARY KEY (id);


--
-- Name: auth_audit_logs auth_audit_logs_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.auth_audit_logs
    ADD CONSTRAINT auth_audit_logs_pkey PRIMARY KEY (id);


--
-- Name: auth_session_versions auth_session_versions_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.auth_session_versions
    ADD CONSTRAINT auth_session_versions_pkey PRIMARY KEY (officer_id);


--
-- Name: ba_signatures ba_signatures_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.ba_signatures
    ADD CONSTRAINT ba_signatures_pkey PRIMARY KEY (id);


--
-- Name: bps_anomaly_overrides bps_anomaly_overrides_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.bps_anomaly_overrides
    ADD CONSTRAINT bps_anomaly_overrides_pkey PRIMARY KEY (id);


--
-- Name: bps_anomaly_overrides bps_anomaly_overrides_source_type_id_tabel_kolom_key_tahun__key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.bps_anomaly_overrides
    ADD CONSTRAINT bps_anomaly_overrides_source_type_id_tabel_kolom_key_tahun__key UNIQUE NULLS NOT DISTINCT (source_type, id_tabel, kolom_key, tahun, kode_wilayah);


--
-- Name: bps_data bps_data_domain_id_var_id_vervar_id_turvar_id_th_id_turtahu_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.bps_data
    ADD CONSTRAINT bps_data_domain_id_var_id_vervar_id_turvar_id_th_id_turtahu_key UNIQUE NULLS NOT DISTINCT (domain_id, var_id, vervar_id, turvar_id, th_id, turtahun_id);


--
-- Name: bps_data bps_data_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.bps_data
    ADD CONSTRAINT bps_data_pkey PRIMARY KEY (id);


--
-- Name: bps_fetch_log bps_fetch_log_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.bps_fetch_log
    ADD CONSTRAINT bps_fetch_log_pkey PRIMARY KEY (id);


--
-- Name: bps_tabel_simdasi bps_tabel_simdasi_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.bps_tabel_simdasi
    ADD CONSTRAINT bps_tabel_simdasi_pkey PRIMARY KEY (id);


--
-- Name: bps_tabel_simdasi bps_tabel_simdasi_wilayah_mfd_id_tabel_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.bps_tabel_simdasi
    ADD CONSTRAINT bps_tabel_simdasi_wilayah_mfd_id_tabel_key UNIQUE (wilayah_mfd, id_tabel);


--
-- Name: bps_variable_mappings bps_variable_mappings_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.bps_variable_mappings
    ADD CONSTRAINT bps_variable_mappings_pkey PRIMARY KEY (id);


--
-- Name: bps_variable_mappings bps_variable_mappings_src_row_label_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.bps_variable_mappings
    ADD CONSTRAINT bps_variable_mappings_src_row_label_key UNIQUE NULLS NOT DISTINCT (source_type, domain_id, var_id, id_tabel, kolom_key, row_label_filter, indicator_id);


--
-- Name: CONSTRAINT bps_variable_mappings_src_row_label_key ON bps_variable_mappings; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON CONSTRAINT bps_variable_mappings_src_row_label_key ON public.bps_variable_mappings IS 'Kunci unik mapping + row_label_filter (Phase 50): satu kolom SIMDASI boleh
   punya beberapa mapping per label baris (mis. APS per jenjang).';


--
-- Name: bps_variables bps_variables_domain_id_var_id_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.bps_variables
    ADD CONSTRAINT bps_variables_domain_id_var_id_key UNIQUE (domain_id, var_id);


--
-- Name: bps_variables bps_variables_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.bps_variables
    ADD CONSTRAINT bps_variables_pkey PRIMARY KEY (id);


--
-- Name: bps_verifications bps_verifications_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.bps_verifications
    ADD CONSTRAINT bps_verifications_pkey PRIMARY KEY (id);


--
-- Name: categories categories_dataset_id_code_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.categories
    ADD CONSTRAINT categories_dataset_id_code_key UNIQUE (dataset_id, code);


--
-- Name: categories categories_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.categories
    ADD CONSTRAINT categories_pkey PRIMARY KEY (id);


--
-- Name: data_record_conflicts data_record_conflicts_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.data_record_conflicts
    ADD CONSTRAINT data_record_conflicts_pkey PRIMARY KEY (id);


--
-- Name: data_records data_records_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.data_records
    ADD CONSTRAINT data_records_pkey PRIMARY KEY (id);


--
-- Name: data_records data_records_unique_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.data_records
    ADD CONSTRAINT data_records_unique_key UNIQUE NULLS NOT DISTINCT (dataset_id, region_code, category_id, year, period_type, period_value);


--
-- Name: data_verifikasi_log data_verifikasi_log_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.data_verifikasi_log
    ADD CONSTRAINT data_verifikasi_log_pkey PRIMARY KEY (id);


--
-- Name: dataset_indicators dataset_indicators_dataset_id_resource_id_indicator_id_colu_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.dataset_indicators
    ADD CONSTRAINT dataset_indicators_dataset_id_resource_id_indicator_id_colu_key UNIQUE NULLS NOT DISTINCT (dataset_id, resource_id, indicator_id, column_ref);


--
-- Name: dataset_indicators dataset_indicators_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.dataset_indicators
    ADD CONSTRAINT dataset_indicators_pkey PRIMARY KEY (id);


--
-- Name: dataset_insights dataset_insights_dataset_id_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.dataset_insights
    ADD CONSTRAINT dataset_insights_dataset_id_key UNIQUE (dataset_id);


--
-- Name: dataset_insights dataset_insights_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.dataset_insights
    ADD CONSTRAINT dataset_insights_pkey PRIMARY KEY (id);


--
-- Name: dataset_metadata_sdi dataset_metadata_sdi_dataset_id_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.dataset_metadata_sdi
    ADD CONSTRAINT dataset_metadata_sdi_dataset_id_key UNIQUE (dataset_id);


--
-- Name: dataset_metadata_sdi dataset_metadata_sdi_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.dataset_metadata_sdi
    ADD CONSTRAINT dataset_metadata_sdi_pkey PRIMARY KEY (id);


--
-- Name: dataset_region_mappings dataset_region_mappings_dataset_id_source_label_source_code_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.dataset_region_mappings
    ADD CONSTRAINT dataset_region_mappings_dataset_id_source_label_source_code_key UNIQUE NULLS NOT DISTINCT (dataset_id, source_label, source_code);


--
-- Name: dataset_region_mappings dataset_region_mappings_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.dataset_region_mappings
    ADD CONSTRAINT dataset_region_mappings_pkey PRIMARY KEY (id);


--
-- Name: dataset_resources dataset_resources_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.dataset_resources
    ADD CONSTRAINT dataset_resources_pkey PRIMARY KEY (id);


--
-- Name: datasets datasets_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.datasets
    ADD CONSTRAINT datasets_pkey PRIMARY KEY (id);


--
-- Name: datasets datasets_slug_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.datasets
    ADD CONSTRAINT datasets_slug_key UNIQUE (slug);


--
-- Name: directory_items directory_items_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.directory_items
    ADD CONSTRAINT directory_items_pkey PRIMARY KEY (id);


--
-- Name: harvest_resources harvest_resources_package_id_resource_id_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.harvest_resources
    ADD CONSTRAINT harvest_resources_package_id_resource_id_key UNIQUE (package_id, resource_id);


--
-- Name: harvest_resources harvest_resources_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.harvest_resources
    ADD CONSTRAINT harvest_resources_pkey PRIMARY KEY (id);


--
-- Name: harvest_runs harvest_runs_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.harvest_runs
    ADD CONSTRAINT harvest_runs_pkey PRIMARY KEY (id);


--
-- Name: harvest_staging harvest_staging_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.harvest_staging
    ADD CONSTRAINT harvest_staging_pkey PRIMARY KEY (id);


--
-- Name: harvest_staging harvest_staging_source_kind_source_key_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.harvest_staging
    ADD CONSTRAINT harvest_staging_source_kind_source_key_key UNIQUE (source_kind, source_key);


--
-- Name: import_logs import_logs_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.import_logs
    ADD CONSTRAINT import_logs_pkey PRIMARY KEY (id);


--
-- Name: indicator_aliases indicator_aliases_indicator_id_normalized_alias_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.indicator_aliases
    ADD CONSTRAINT indicator_aliases_indicator_id_normalized_alias_key UNIQUE (indicator_id, normalized_alias);


--
-- Name: indicator_aliases indicator_aliases_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.indicator_aliases
    ADD CONSTRAINT indicator_aliases_pkey PRIMARY KEY (id);


--
-- Name: indicator_categories indicator_categories_indicator_id_code_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.indicator_categories
    ADD CONSTRAINT indicator_categories_indicator_id_code_key UNIQUE (indicator_id, code);


--
-- Name: indicator_categories indicator_categories_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.indicator_categories
    ADD CONSTRAINT indicator_categories_pkey PRIMARY KEY (id);


--
-- Name: indicator_quality indicator_quality_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.indicator_quality
    ADD CONSTRAINT indicator_quality_pkey PRIMARY KEY (id);


--
-- Name: indicator_quality indicator_quality_slug_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.indicator_quality
    ADD CONSTRAINT indicator_quality_slug_key UNIQUE (slug);


--
-- Name: indicator_sources indicator_sources_dataset_id_indicator_id_package_id_resour_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.indicator_sources
    ADD CONSTRAINT indicator_sources_dataset_id_indicator_id_package_id_resour_key UNIQUE NULLS NOT DISTINCT (dataset_id, indicator_id, package_id, resource_id);


--
-- Name: indicator_sources indicator_sources_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.indicator_sources
    ADD CONSTRAINT indicator_sources_pkey PRIMARY KEY (id);


--
-- Name: indicator_targets indicator_targets_dataset_year_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.indicator_targets
    ADD CONSTRAINT indicator_targets_dataset_year_key UNIQUE (dataset_id, year);


--
-- Name: indicator_targets indicator_targets_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.indicator_targets
    ADD CONSTRAINT indicator_targets_pkey PRIMARY KEY (id);


--
-- Name: indicators indicators_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.indicators
    ADD CONSTRAINT indicators_pkey PRIMARY KEY (id);


--
-- Name: indicators indicators_slug_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.indicators
    ADD CONSTRAINT indicators_slug_key UNIQUE (slug);


--
-- Name: jadwal_rilis_opd jadwal_rilis_opd_kode_opd_title_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.jadwal_rilis_opd
    ADD CONSTRAINT jadwal_rilis_opd_kode_opd_title_key UNIQUE (kode_opd, title);


--
-- Name: jadwal_rilis_opd jadwal_rilis_opd_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.jadwal_rilis_opd
    ADD CONSTRAINT jadwal_rilis_opd_pkey PRIMARY KEY (id);


--
-- Name: login_attempts login_attempts_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.login_attempts
    ADD CONSTRAINT login_attempts_pkey PRIMARY KEY (bucket_key);


--
-- Name: narasi_versi narasi_versi_dataset_id_versi_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.narasi_versi
    ADD CONSTRAINT narasi_versi_dataset_id_versi_key UNIQUE (dataset_id, versi);


--
-- Name: narasi_versi narasi_versi_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.narasi_versi
    ADD CONSTRAINT narasi_versi_pkey PRIMARY KEY (id);


--
-- Name: officer_profiles officer_profiles_email_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.officer_profiles
    ADD CONSTRAINT officer_profiles_email_key UNIQUE (email);


--
-- Name: officer_profiles officer_profiles_nip_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.officer_profiles
    ADD CONSTRAINT officer_profiles_nip_key UNIQUE (nip);


--
-- Name: officer_profiles officer_profiles_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.officer_profiles
    ADD CONSTRAINT officer_profiles_pkey PRIMARY KEY (id);


--
-- Name: organizations organizations_kode_opd_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.organizations
    ADD CONSTRAINT organizations_kode_opd_key UNIQUE (kode_opd);


--
-- Name: organizations organizations_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.organizations
    ADD CONSTRAINT organizations_pkey PRIMARY KEY (id);


--
-- Name: organizations organizations_slug_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.organizations
    ADD CONSTRAINT organizations_slug_key UNIQUE (slug);


--
-- Name: promotion_tickets promotion_tickets_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.promotion_tickets
    ADD CONSTRAINT promotion_tickets_pkey PRIMARY KEY (id);


--
-- Name: record_revisions record_revisions_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.record_revisions
    ADD CONSTRAINT record_revisions_pkey PRIMARY KEY (id);


--
-- Name: region_aliases region_aliases_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.region_aliases
    ADD CONSTRAINT region_aliases_pkey PRIMARY KEY (id);


--
-- Name: region_aliases region_aliases_region_code_normalized_alias_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.region_aliases
    ADD CONSTRAINT region_aliases_region_code_normalized_alias_key UNIQUE (region_code, normalized_alias);


--
-- Name: regions regions_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.regions
    ADD CONSTRAINT regions_pkey PRIMARY KEY (code);


--
-- Name: sakip_theme_taggings sakip_theme_taggings_dataset_id_subactivity_id_fiscal_year_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sakip_theme_taggings
    ADD CONSTRAINT sakip_theme_taggings_dataset_id_subactivity_id_fiscal_year_key UNIQUE (dataset_id, subactivity_id, fiscal_year);


--
-- Name: sakip_theme_taggings sakip_theme_taggings_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sakip_theme_taggings
    ADD CONSTRAINT sakip_theme_taggings_pkey PRIMARY KEY (id);


--
-- Name: simdasi_data simdasi_data_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.simdasi_data
    ADD CONSTRAINT simdasi_data_pkey PRIMARY KEY (id);


--
-- Name: source_mappings source_mappings_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.source_mappings
    ADD CONSTRAINT source_mappings_pkey PRIMARY KEY (id);


--
-- Name: source_mappings source_mappings_source_kind_source_key_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.source_mappings
    ADD CONSTRAINT source_mappings_source_kind_source_key_key UNIQUE (source_kind, source_key);


--
-- Name: spatial_layers spatial_layers_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.spatial_layers
    ADD CONSTRAINT spatial_layers_pkey PRIMARY KEY (id);


--
-- Name: topics topics_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.topics
    ADD CONSTRAINT topics_pkey PRIMARY KEY (id);


--
-- Name: topics topics_slug_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.topics
    ADD CONSTRAINT topics_slug_key UNIQUE (slug);


--
-- Name: auth_audit_logs_created_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX auth_audit_logs_created_idx ON public.auth_audit_logs USING btree (created_at DESC);


--
-- Name: ba_signatures_dataset_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX ba_signatures_dataset_idx ON public.ba_signatures USING btree (dataset_slug);


--
-- Name: datasets_fts_gin_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX datasets_fts_gin_idx ON public.datasets USING gin (((setweight(to_tsvector('indonesian'::regconfig, (COALESCE(title, ''::character varying))::text), 'A'::"char") || setweight(to_tsvector('indonesian'::regconfig, COALESCE(description, ''::text)), 'B'::"char"))));


--
-- Name: idx_audit_logs_activity_time; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_audit_logs_activity_time ON public.audit_logs USING btree (activity_type, "timestamp" DESC);


--
-- Name: idx_audit_logs_actor_id; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_audit_logs_actor_id ON public.audit_logs USING btree (actor_id) WHERE (actor_id IS NOT NULL);


--
-- Name: idx_audit_logs_dataset; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_audit_logs_dataset ON public.audit_logs USING btree (dataset_id);


--
-- Name: idx_audit_logs_entity; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_audit_logs_entity ON public.audit_logs USING btree (entity_type, entity_id) WHERE (entity_type IS NOT NULL);


--
-- Name: idx_audit_logs_timestamp; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_audit_logs_timestamp ON public.audit_logs USING btree ("timestamp" DESC);


--
-- Name: idx_auth_audit_logs_created; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_auth_audit_logs_created ON public.auth_audit_logs USING btree (created_at DESC);


--
-- Name: idx_auth_audit_logs_officer; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_auth_audit_logs_officer ON public.auth_audit_logs USING btree (officer_id) WHERE (officer_id IS NOT NULL);


--
-- Name: idx_bps_data_th; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_bps_data_th ON public.bps_data USING btree (th_id);


--
-- Name: idx_bps_data_var; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_bps_data_var ON public.bps_data USING btree (var_id);


--
-- Name: idx_bps_fetch_log_time; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_bps_fetch_log_time ON public.bps_fetch_log USING btree (fetched_at DESC);


--
-- Name: idx_bps_tabel_simdasi_kode; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_bps_tabel_simdasi_kode ON public.bps_tabel_simdasi USING btree (kode_tabel);


--
-- Name: idx_bps_variable_mappings_indicator; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_bps_variable_mappings_indicator ON public.bps_variable_mappings USING btree (indicator_id);


--
-- Name: idx_bps_variable_mappings_status; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_bps_variable_mappings_status ON public.bps_variable_mappings USING btree (mapping_status);


--
-- Name: idx_bps_variable_mappings_tabel; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_bps_variable_mappings_tabel ON public.bps_variable_mappings USING btree (id_tabel, kolom_key);


--
-- Name: idx_bps_variable_mappings_var; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_bps_variable_mappings_var ON public.bps_variable_mappings USING btree (var_id);


--
-- Name: idx_bps_variables_domain; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_bps_variables_domain ON public.bps_variables USING btree (domain_id);


--
-- Name: idx_bps_variables_sub; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_bps_variables_sub ON public.bps_variables USING btree (sub_id);


--
-- Name: idx_bps_verifications_dataset; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_bps_verifications_dataset ON public.bps_verifications USING btree (dataset_id);


--
-- Name: idx_data_record_conflicts_indicator; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_data_record_conflicts_indicator ON public.data_record_conflicts USING btree (indicator_id, region_code, year);


--
-- Name: idx_data_records_bps_mapping; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_data_records_bps_mapping ON public.data_records USING btree (bps_mapping_id);


--
-- Name: idx_data_records_indicator; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_data_records_indicator ON public.data_records USING btree (indicator_id, region_code, year);


--
-- Name: idx_data_records_source; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_data_records_source ON public.data_records USING btree (source);


--
-- Name: idx_data_records_validation; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_data_records_validation ON public.data_records USING btree (validation_status);


--
-- Name: idx_dataset_indicators_dataset; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_dataset_indicators_dataset ON public.dataset_indicators USING btree (dataset_id);


--
-- Name: idx_dataset_indicators_indicator; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_dataset_indicators_indicator ON public.dataset_indicators USING btree (indicator_id);


--
-- Name: idx_dataset_indicators_status; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_dataset_indicators_status ON public.dataset_indicators USING btree (mapping_status);


--
-- Name: idx_dataset_region_mappings_dataset; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_dataset_region_mappings_dataset ON public.dataset_region_mappings USING btree (dataset_id, mapping_status);


--
-- Name: idx_dataset_region_mappings_region; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_dataset_region_mappings_region ON public.dataset_region_mappings USING btree (region_code);


--
-- Name: idx_dataset_resources_dataset; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_dataset_resources_dataset ON public.dataset_resources USING btree (dataset_id);


--
-- Name: idx_datasets_alias_slugs; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_datasets_alias_slugs ON public.datasets USING gin (alias_slugs);


--
-- Name: idx_datasets_indicator; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_datasets_indicator ON public.datasets USING btree (indicator_id);


--
-- Name: idx_datasets_indicator_id; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_datasets_indicator_id ON public.datasets USING btree (indicator_id) WHERE (indicator_id IS NOT NULL);


--
-- Name: idx_datasets_lifecycle_featured; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_datasets_lifecycle_featured ON public.datasets USING btree (lifecycle_status, is_featured);


--
-- Name: idx_datasets_narasi_aktif; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_datasets_narasi_aktif ON public.datasets USING btree (narasi_aktif_id);


--
-- Name: idx_datasets_search_vector; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_datasets_search_vector ON public.datasets USING gin (search_vector);


--
-- Name: idx_directory_items_dataset; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_directory_items_dataset ON public.directory_items USING btree (dataset_id);


--
-- Name: idx_directory_items_properties; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_directory_items_properties ON public.directory_items USING gin (properties);


--
-- Name: idx_directory_items_region; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_directory_items_region ON public.directory_items USING btree (region_code);


--
-- Name: idx_harvest_resources_format; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_harvest_resources_format ON public.harvest_resources USING btree (format);


--
-- Name: idx_harvest_resources_status; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_harvest_resources_status ON public.harvest_resources USING btree (download_status, parse_status);


--
-- Name: idx_harvest_runs_started; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_harvest_runs_started ON public.harvest_runs USING btree (started_at DESC);


--
-- Name: idx_harvest_staging_kind; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_harvest_staging_kind ON public.harvest_staging USING btree (source_kind);


--
-- Name: idx_import_logs_created; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_import_logs_created ON public.import_logs USING btree (created_at DESC);


--
-- Name: idx_import_logs_dataset; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_import_logs_dataset ON public.import_logs USING btree (dataset_id);


--
-- Name: idx_indicator_aliases_norm; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_indicator_aliases_norm ON public.indicator_aliases USING btree (normalized_alias);


--
-- Name: idx_indicator_categories_indicator; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_indicator_categories_indicator ON public.indicator_categories USING btree (indicator_id);


--
-- Name: idx_indicator_quality_indicator; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_indicator_quality_indicator ON public.indicator_quality USING btree (indicator_id);


--
-- Name: idx_indicator_quality_tier; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_indicator_quality_tier ON public.indicator_quality USING btree (tier);


--
-- Name: idx_indicator_sources_dataset; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_indicator_sources_dataset ON public.indicator_sources USING btree (dataset_id);


--
-- Name: idx_indicator_sources_indicator; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_indicator_sources_indicator ON public.indicator_sources USING btree (indicator_id, mapping_status);


--
-- Name: idx_indicator_sources_package; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_indicator_sources_package ON public.indicator_sources USING btree (package_id);


--
-- Name: idx_indicator_targets_dataset; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_indicator_targets_dataset ON public.indicator_targets USING btree (dataset_id);


--
-- Name: idx_indicator_targets_year; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_indicator_targets_year ON public.indicator_targets USING btree (year);


--
-- Name: idx_indicators_active_priority; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_indicators_active_priority ON public.indicators USING btree (is_active, priority);


--
-- Name: idx_indicators_parent; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_indicators_parent ON public.indicators USING btree (parent_id);


--
-- Name: idx_indicators_sector; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_indicators_sector ON public.indicators USING btree (sector, priority);


--
-- Name: idx_indicators_topic; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_indicators_topic ON public.indicators USING btree (topic_id);


--
-- Name: idx_jadwal_rilis_catalog_dataset_id; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_jadwal_rilis_catalog_dataset_id ON public.jadwal_rilis_opd USING btree (catalog_dataset_id) WHERE (catalog_dataset_id IS NOT NULL);


--
-- Name: idx_jadwal_rilis_catalog_slug; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_jadwal_rilis_catalog_slug ON public.jadwal_rilis_opd USING btree (catalog_slug) WHERE (catalog_slug IS NOT NULL);


--
-- Name: idx_jadwal_rilis_kepatuhan; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_jadwal_rilis_kepatuhan ON public.jadwal_rilis_opd USING btree (status_kepatuhan) WHERE (status_kepatuhan IS NOT NULL);


--
-- Name: idx_jadwal_rilis_kode_opd; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_jadwal_rilis_kode_opd ON public.jadwal_rilis_opd USING btree (kode_opd);


--
-- Name: idx_jadwal_rilis_locked; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_jadwal_rilis_locked ON public.jadwal_rilis_opd USING btree (is_locked_manual);


--
-- Name: idx_jadwal_rilis_source; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_jadwal_rilis_source ON public.jadwal_rilis_opd USING btree (source);


--
-- Name: idx_login_attempts_locked_until; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_login_attempts_locked_until ON public.login_attempts USING btree (locked_until) WHERE (locked_until IS NOT NULL);


--
-- Name: idx_narasi_versi_author; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_narasi_versi_author ON public.narasi_versi USING btree (author_id) WHERE (author_id IS NOT NULL);


--
-- Name: idx_narasi_versi_dataset; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_narasi_versi_dataset ON public.narasi_versi USING btree (dataset_id, status);


--
-- Name: idx_narasi_versi_status_updated; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_narasi_versi_status_updated ON public.narasi_versi USING btree (status, updated_at DESC);


--
-- Name: idx_officer_email; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_officer_email ON public.officer_profiles USING btree (email);


--
-- Name: idx_officer_nip; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_officer_nip ON public.officer_profiles USING btree (nip);


--
-- Name: idx_officer_profiles_active_role; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_officer_profiles_active_role ON public.officer_profiles USING btree (is_active, role);


--
-- Name: idx_officer_profiles_kode_opd; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_officer_profiles_kode_opd ON public.officer_profiles USING btree (kode_opd) WHERE (kode_opd IS NOT NULL);


--
-- Name: idx_officer_role; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_officer_role ON public.officer_profiles USING btree (role);


--
-- Name: idx_organizations_active_peran; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_organizations_active_peran ON public.organizations USING btree (is_active, peran);


--
-- Name: idx_organizations_alias_names; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_organizations_alias_names ON public.organizations USING gin (alias_names);


--
-- Name: idx_organizations_merged_into; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_organizations_merged_into ON public.organizations USING btree (merged_into_id) WHERE (merged_into_id IS NOT NULL);


--
-- Name: idx_promotion_tickets_status; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_promotion_tickets_status ON public.promotion_tickets USING btree (review_status);


--
-- Name: idx_record_revisions_dataset; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_record_revisions_dataset ON public.record_revisions USING btree (dataset_id);


--
-- Name: idx_record_revisions_record; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_record_revisions_record ON public.record_revisions USING btree (record_id);


--
-- Name: idx_region_aliases_norm; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_region_aliases_norm ON public.region_aliases USING btree (normalized_alias);


--
-- Name: idx_regions_active; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_regions_active ON public.regions USING btree (is_active);


--
-- Name: idx_regions_level_active; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_regions_level_active ON public.regions USING btree (level, is_active);


--
-- Name: idx_regions_parent; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_regions_parent ON public.regions USING btree (parent_code);


--
-- Name: idx_regions_parent_code; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_regions_parent_code ON public.regions USING btree (parent_code) WHERE (parent_code IS NOT NULL);


--
-- Name: idx_regions_type; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_regions_type ON public.regions USING btree (type);


--
-- Name: idx_regions_type_active; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_regions_type_active ON public.regions USING btree (type, is_active);


--
-- Name: idx_sakip_taggings_dataset; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_sakip_taggings_dataset ON public.sakip_theme_taggings USING btree (dataset_id);


--
-- Name: idx_simdasi_data_kolom; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_simdasi_data_kolom ON public.simdasi_data USING btree (kolom_key);


--
-- Name: idx_simdasi_data_tabel; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_simdasi_data_tabel ON public.simdasi_data USING btree (id_tabel, tahun);


--
-- Name: idx_source_mappings_active; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_source_mappings_active ON public.source_mappings USING btree (is_active, target_kind);


--
-- Name: idx_spatial_layers_dataset; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_spatial_layers_dataset ON public.spatial_layers USING btree (dataset_id);


--
-- Name: idx_spatial_layers_region; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_spatial_layers_region ON public.spatial_layers USING btree (region_code) WHERE (region_code IS NOT NULL);


--
-- Name: idx_topics_active_sort; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_topics_active_sort ON public.topics USING btree (is_active, sort_order, name);


--
-- Name: idx_verifikasi_log_actor; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_verifikasi_log_actor ON public.data_verifikasi_log USING btree (actor_id) WHERE (actor_id IS NOT NULL);


--
-- Name: idx_verifikasi_log_dataset; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_verifikasi_log_dataset ON public.data_verifikasi_log USING btree (dataset_id);


--
-- Name: idx_verifikasi_log_kode_rel; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_verifikasi_log_kode_rel ON public.data_verifikasi_log USING btree (kode_rel) WHERE (kode_rel IS NOT NULL);


--
-- Name: idx_verifikasi_log_slug; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_verifikasi_log_slug ON public.data_verifikasi_log USING btree (dataset_slug) WHERE (dataset_slug IS NOT NULL);


--
-- Name: idx_verifikasi_log_time; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_verifikasi_log_time ON public.data_verifikasi_log USING btree (verified_at DESC);


--
-- Name: login_attempts_locked_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX login_attempts_locked_idx ON public.login_attempts USING btree (locked_until) WHERE (locked_until IS NOT NULL);


--
-- Name: regions_code_bps_key; Type: INDEX; Schema: public; Owner: -
--

CREATE UNIQUE INDEX regions_code_bps_key ON public.regions USING btree (code_bps) WHERE (code_bps IS NOT NULL);


--
-- Name: regions_code_kemendagri_key; Type: INDEX; Schema: public; Owner: -
--

CREATE UNIQUE INDEX regions_code_kemendagri_key ON public.regions USING btree (code_kemendagri) WHERE (code_kemendagri IS NOT NULL);


--
-- Name: regions_slug_key; Type: INDEX; Schema: public; Owner: -
--

CREATE UNIQUE INDEX regions_slug_key ON public.regions USING btree (slug) WHERE (slug IS NOT NULL);


--
-- Name: simdasi_data_unique_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE UNIQUE INDEX simdasi_data_unique_idx ON public.simdasi_data USING btree (wilayah_mfd_induk, id_tabel, tahun, kolom_key, COALESCE(kode_wilayah, ''::character varying), row_label);


--
-- Name: datasets trg_datasets_search_vector; Type: TRIGGER; Schema: public; Owner: -
--

CREATE TRIGGER trg_datasets_search_vector BEFORE INSERT OR UPDATE OF title, description, slug, organization_id, topic_id ON public.datasets FOR EACH ROW EXECUTE FUNCTION public.datasets_sync_search_vector();


--
-- Name: bps_variable_mappings bps_variable_mappings_fixed_region_code_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.bps_variable_mappings
    ADD CONSTRAINT bps_variable_mappings_fixed_region_code_fkey FOREIGN KEY (fixed_region_code) REFERENCES public.regions(code) ON DELETE SET NULL;


--
-- Name: bps_variable_mappings bps_variable_mappings_indicator_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.bps_variable_mappings
    ADD CONSTRAINT bps_variable_mappings_indicator_id_fkey FOREIGN KEY (indicator_id) REFERENCES public.indicators(id) ON DELETE CASCADE;


--
-- Name: categories categories_dataset_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.categories
    ADD CONSTRAINT categories_dataset_id_fkey FOREIGN KEY (dataset_id) REFERENCES public.datasets(id) ON DELETE CASCADE;


--
-- Name: data_record_conflicts data_record_conflicts_indicator_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.data_record_conflicts
    ADD CONSTRAINT data_record_conflicts_indicator_id_fkey FOREIGN KEY (indicator_id) REFERENCES public.indicators(id) ON DELETE CASCADE;


--
-- Name: data_record_conflicts data_record_conflicts_region_code_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.data_record_conflicts
    ADD CONSTRAINT data_record_conflicts_region_code_fkey FOREIGN KEY (region_code) REFERENCES public.regions(code);


--
-- Name: data_records data_records_bps_mapping_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.data_records
    ADD CONSTRAINT data_records_bps_mapping_id_fkey FOREIGN KEY (bps_mapping_id) REFERENCES public.bps_variable_mappings(id) ON DELETE SET NULL;


--
-- Name: data_records data_records_category_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.data_records
    ADD CONSTRAINT data_records_category_id_fkey FOREIGN KEY (category_id) REFERENCES public.categories(id) ON DELETE CASCADE;


--
-- Name: data_records data_records_dataset_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.data_records
    ADD CONSTRAINT data_records_dataset_id_fkey FOREIGN KEY (dataset_id) REFERENCES public.datasets(id) ON DELETE CASCADE;


--
-- Name: data_records data_records_indicator_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.data_records
    ADD CONSTRAINT data_records_indicator_id_fkey FOREIGN KEY (indicator_id) REFERENCES public.indicators(id) ON DELETE SET NULL;


--
-- Name: data_records data_records_mapping_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.data_records
    ADD CONSTRAINT data_records_mapping_id_fkey FOREIGN KEY (mapping_id) REFERENCES public.dataset_indicators(id) ON DELETE SET NULL;


--
-- Name: data_records data_records_region_code_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.data_records
    ADD CONSTRAINT data_records_region_code_fkey FOREIGN KEY (region_code) REFERENCES public.regions(code) ON DELETE RESTRICT;


--
-- Name: data_verifikasi_log data_verifikasi_log_dataset_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.data_verifikasi_log
    ADD CONSTRAINT data_verifikasi_log_dataset_id_fkey FOREIGN KEY (dataset_id) REFERENCES public.datasets(id) ON DELETE SET NULL;


--
-- Name: dataset_indicators dataset_indicators_dataset_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.dataset_indicators
    ADD CONSTRAINT dataset_indicators_dataset_id_fkey FOREIGN KEY (dataset_id) REFERENCES public.datasets(id) ON DELETE CASCADE;


--
-- Name: dataset_indicators dataset_indicators_indicator_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.dataset_indicators
    ADD CONSTRAINT dataset_indicators_indicator_id_fkey FOREIGN KEY (indicator_id) REFERENCES public.indicators(id) ON DELETE CASCADE;


--
-- Name: dataset_indicators dataset_indicators_resource_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.dataset_indicators
    ADD CONSTRAINT dataset_indicators_resource_id_fkey FOREIGN KEY (resource_id) REFERENCES public.dataset_resources(id) ON DELETE CASCADE;


--
-- Name: dataset_insights dataset_insights_dataset_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.dataset_insights
    ADD CONSTRAINT dataset_insights_dataset_id_fkey FOREIGN KEY (dataset_id) REFERENCES public.datasets(id) ON DELETE CASCADE;


--
-- Name: dataset_insights dataset_insights_region_code_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.dataset_insights
    ADD CONSTRAINT dataset_insights_region_code_fkey FOREIGN KEY (region_code) REFERENCES public.regions(code) ON DELETE SET NULL;


--
-- Name: dataset_metadata_sdi dataset_metadata_sdi_dataset_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.dataset_metadata_sdi
    ADD CONSTRAINT dataset_metadata_sdi_dataset_id_fkey FOREIGN KEY (dataset_id) REFERENCES public.datasets(id) ON DELETE CASCADE;


--
-- Name: dataset_region_mappings dataset_region_mappings_dataset_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.dataset_region_mappings
    ADD CONSTRAINT dataset_region_mappings_dataset_id_fkey FOREIGN KEY (dataset_id) REFERENCES public.datasets(id) ON DELETE CASCADE;


--
-- Name: dataset_region_mappings dataset_region_mappings_region_code_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.dataset_region_mappings
    ADD CONSTRAINT dataset_region_mappings_region_code_fkey FOREIGN KEY (region_code) REFERENCES public.regions(code);


--
-- Name: dataset_resources dataset_resources_dataset_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.dataset_resources
    ADD CONSTRAINT dataset_resources_dataset_id_fkey FOREIGN KEY (dataset_id) REFERENCES public.datasets(id) ON DELETE CASCADE;


--
-- Name: datasets datasets_indicator_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.datasets
    ADD CONSTRAINT datasets_indicator_id_fkey FOREIGN KEY (indicator_id) REFERENCES public.indicators(id) ON DELETE SET NULL;


--
-- Name: datasets datasets_narasi_aktif_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.datasets
    ADD CONSTRAINT datasets_narasi_aktif_id_fkey FOREIGN KEY (narasi_aktif_id) REFERENCES public.narasi_versi(id) ON DELETE SET NULL;


--
-- Name: datasets datasets_organization_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.datasets
    ADD CONSTRAINT datasets_organization_id_fkey FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE RESTRICT;


--
-- Name: datasets datasets_topic_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.datasets
    ADD CONSTRAINT datasets_topic_id_fkey FOREIGN KEY (topic_id) REFERENCES public.topics(id) ON DELETE RESTRICT;


--
-- Name: directory_items directory_items_dataset_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.directory_items
    ADD CONSTRAINT directory_items_dataset_id_fkey FOREIGN KEY (dataset_id) REFERENCES public.datasets(id) ON DELETE CASCADE;


--
-- Name: directory_items directory_items_region_code_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.directory_items
    ADD CONSTRAINT directory_items_region_code_fkey FOREIGN KEY (region_code) REFERENCES public.regions(code) ON DELETE SET NULL;


--
-- Name: harvest_resources harvest_resources_dataset_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.harvest_resources
    ADD CONSTRAINT harvest_resources_dataset_id_fkey FOREIGN KEY (dataset_id) REFERENCES public.datasets(id) ON DELETE SET NULL;


--
-- Name: harvest_staging harvest_staging_run_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.harvest_staging
    ADD CONSTRAINT harvest_staging_run_id_fkey FOREIGN KEY (run_id) REFERENCES public.harvest_runs(id) ON DELETE SET NULL;


--
-- Name: import_logs import_logs_dataset_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.import_logs
    ADD CONSTRAINT import_logs_dataset_id_fkey FOREIGN KEY (dataset_id) REFERENCES public.datasets(id) ON DELETE SET NULL;


--
-- Name: indicator_aliases indicator_aliases_indicator_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.indicator_aliases
    ADD CONSTRAINT indicator_aliases_indicator_id_fkey FOREIGN KEY (indicator_id) REFERENCES public.indicators(id) ON DELETE CASCADE;


--
-- Name: indicator_categories indicator_categories_indicator_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.indicator_categories
    ADD CONSTRAINT indicator_categories_indicator_id_fkey FOREIGN KEY (indicator_id) REFERENCES public.indicators(id) ON DELETE CASCADE;


--
-- Name: indicator_categories indicator_categories_parent_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.indicator_categories
    ADD CONSTRAINT indicator_categories_parent_id_fkey FOREIGN KEY (parent_id) REFERENCES public.indicator_categories(id) ON DELETE SET NULL;


--
-- Name: indicator_sources indicator_sources_dataset_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.indicator_sources
    ADD CONSTRAINT indicator_sources_dataset_id_fkey FOREIGN KEY (dataset_id) REFERENCES public.datasets(id) ON DELETE CASCADE;


--
-- Name: indicator_sources indicator_sources_indicator_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.indicator_sources
    ADD CONSTRAINT indicator_sources_indicator_id_fkey FOREIGN KEY (indicator_id) REFERENCES public.indicators(id) ON DELETE CASCADE;


--
-- Name: indicator_targets indicator_targets_dataset_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.indicator_targets
    ADD CONSTRAINT indicator_targets_dataset_id_fkey FOREIGN KEY (dataset_id) REFERENCES public.datasets(id) ON DELETE CASCADE;


--
-- Name: indicators indicators_parent_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.indicators
    ADD CONSTRAINT indicators_parent_id_fkey FOREIGN KEY (parent_id) REFERENCES public.indicators(id) ON DELETE SET NULL;


--
-- Name: indicators indicators_topic_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.indicators
    ADD CONSTRAINT indicators_topic_id_fkey FOREIGN KEY (topic_id) REFERENCES public.topics(id) ON DELETE SET NULL;


--
-- Name: jadwal_rilis_opd jadwal_rilis_opd_catalog_dataset_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.jadwal_rilis_opd
    ADD CONSTRAINT jadwal_rilis_opd_catalog_dataset_id_fkey FOREIGN KEY (catalog_dataset_id) REFERENCES public.datasets(id) ON DELETE SET NULL;


--
-- Name: jadwal_rilis_opd jadwal_rilis_opd_kode_opd_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.jadwal_rilis_opd
    ADD CONSTRAINT jadwal_rilis_opd_kode_opd_fkey FOREIGN KEY (kode_opd) REFERENCES public.organizations(kode_opd) ON UPDATE CASCADE ON DELETE RESTRICT;


--
-- Name: narasi_versi narasi_versi_dataset_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.narasi_versi
    ADD CONSTRAINT narasi_versi_dataset_id_fkey FOREIGN KEY (dataset_id) REFERENCES public.datasets(id) ON DELETE CASCADE;


--
-- Name: narasi_versi narasi_versi_region_code_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.narasi_versi
    ADD CONSTRAINT narasi_versi_region_code_fkey FOREIGN KEY (region_code) REFERENCES public.regions(code) ON DELETE SET NULL;


--
-- Name: officer_profiles officer_profiles_kode_opd_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.officer_profiles
    ADD CONSTRAINT officer_profiles_kode_opd_fkey FOREIGN KEY (kode_opd) REFERENCES public.organizations(kode_opd) ON UPDATE CASCADE ON DELETE SET NULL;


--
-- Name: organizations organizations_merged_into_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.organizations
    ADD CONSTRAINT organizations_merged_into_id_fkey FOREIGN KEY (merged_into_id) REFERENCES public.organizations(id) ON DELETE SET NULL;


--
-- Name: record_revisions record_revisions_dataset_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.record_revisions
    ADD CONSTRAINT record_revisions_dataset_id_fkey FOREIGN KEY (dataset_id) REFERENCES public.datasets(id) ON DELETE CASCADE;


--
-- Name: region_aliases region_aliases_region_code_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.region_aliases
    ADD CONSTRAINT region_aliases_region_code_fkey FOREIGN KEY (region_code) REFERENCES public.regions(code) ON DELETE CASCADE;


--
-- Name: regions regions_parent_code_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.regions
    ADD CONSTRAINT regions_parent_code_fkey FOREIGN KEY (parent_code) REFERENCES public.regions(code) ON DELETE SET NULL;


--
-- Name: spatial_layers spatial_layers_dataset_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.spatial_layers
    ADD CONSTRAINT spatial_layers_dataset_id_fkey FOREIGN KEY (dataset_id) REFERENCES public.datasets(id) ON DELETE CASCADE;


--
-- Name: spatial_layers spatial_layers_region_code_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.spatial_layers
    ADD CONSTRAINT spatial_layers_region_code_fkey FOREIGN KEY (region_code) REFERENCES public.regions(code) ON UPDATE CASCADE ON DELETE SET NULL;


--
-- Name: indicator_targets Allow read access to indicator_targets; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY "Allow read access to indicator_targets" ON public.indicator_targets FOR SELECT TO anon, authenticated USING (true);


--
-- Name: narasi_versi Public Read Approved Narasi; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY "Public Read Approved Narasi" ON public.narasi_versi FOR SELECT TO anon, authenticated USING (((status)::text = 'approved'::text));


--
-- Name: categories Public Read Categories; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY "Public Read Categories" ON public.categories FOR SELECT TO anon, authenticated USING (true);


--
-- Name: data_records Public Read Data Records; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY "Public Read Data Records" ON public.data_records FOR SELECT TO anon, authenticated USING (true);


--
-- Name: dataset_resources Public Read Dataset Resources; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY "Public Read Dataset Resources" ON public.dataset_resources FOR SELECT TO anon, authenticated USING (true);


--
-- Name: datasets Public Read Datasets; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY "Public Read Datasets" ON public.datasets FOR SELECT TO anon, authenticated USING (true);


--
-- Name: directory_items Public Read Directory Items; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY "Public Read Directory Items" ON public.directory_items FOR SELECT TO anon, authenticated USING (true);


--
-- Name: indicators Public Read Indicators; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY "Public Read Indicators" ON public.indicators FOR SELECT TO anon, authenticated USING ((is_active = true));


--
-- Name: dataset_insights Public Read Insights; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY "Public Read Insights" ON public.dataset_insights FOR SELECT TO anon, authenticated USING (((review_status)::text = ANY (ARRAY[('approved'::character varying)::text, ('published'::character varying)::text])));


--
-- Name: jadwal_rilis_opd Public Read Jadwal Rilis; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY "Public Read Jadwal Rilis" ON public.jadwal_rilis_opd FOR SELECT TO anon, authenticated USING (true);


--
-- Name: dataset_metadata_sdi Public Read Metadata SDI; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY "Public Read Metadata SDI" ON public.dataset_metadata_sdi FOR SELECT TO anon, authenticated USING (true);


--
-- Name: organizations Public Read Organizations; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY "Public Read Organizations" ON public.organizations FOR SELECT TO anon, authenticated USING (true);


--
-- Name: regions Public Read Regions; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY "Public Read Regions" ON public.regions FOR SELECT TO anon, authenticated USING (true);


--
-- Name: spatial_layers Public Read Spatial Layers; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY "Public Read Spatial Layers" ON public.spatial_layers FOR SELECT TO anon, authenticated USING (true);


--
-- Name: topics Public Read Topics; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY "Public Read Topics" ON public.topics FOR SELECT TO anon, authenticated USING (true);


--
-- Name: bps_variable_mappings Public read approved bps variable mappings; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY "Public read approved bps variable mappings" ON public.bps_variable_mappings FOR SELECT TO anon, authenticated USING (((mapping_status)::text = 'approved'::text));


--
-- Name: dataset_indicators Public read approved dataset indicators; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY "Public read approved dataset indicators" ON public.dataset_indicators FOR SELECT TO anon, authenticated USING (((mapping_status)::text = 'approved'::text));


--
-- Name: indicator_sources Public read approved indicator sources; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY "Public read approved indicator sources" ON public.indicator_sources FOR SELECT TO anon, authenticated USING (((mapping_status)::text = 'approved'::text));


--
-- Name: indicator_aliases Public read indicator aliases; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY "Public read indicator aliases" ON public.indicator_aliases FOR SELECT TO anon, authenticated USING (true);


--
-- Name: indicator_categories Public read indicator categories; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY "Public read indicator categories" ON public.indicator_categories FOR SELECT TO anon, authenticated USING (true);


--
-- Name: indicator_quality Public read indicator quality; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY "Public read indicator quality" ON public.indicator_quality FOR SELECT TO anon, authenticated USING (true);


--
-- Name: indicators Public read indicators; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY "Public read indicators" ON public.indicators FOR SELECT TO anon, authenticated USING ((is_active = true));


--
-- Name: region_aliases Public read region aliases; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY "Public read region aliases" ON public.region_aliases FOR SELECT TO anon, authenticated USING (true);


--
-- Name: audit_logs; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.audit_logs ENABLE ROW LEVEL SECURITY;

--
-- Name: auth_audit_logs; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.auth_audit_logs ENABLE ROW LEVEL SECURITY;

--
-- Name: auth_session_versions; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.auth_session_versions ENABLE ROW LEVEL SECURITY;

--
-- Name: ba_signatures; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.ba_signatures ENABLE ROW LEVEL SECURITY;

--
-- Name: bps_anomaly_overrides; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.bps_anomaly_overrides ENABLE ROW LEVEL SECURITY;

--
-- Name: bps_data; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.bps_data ENABLE ROW LEVEL SECURITY;

--
-- Name: bps_fetch_log; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.bps_fetch_log ENABLE ROW LEVEL SECURITY;

--
-- Name: bps_tabel_simdasi; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.bps_tabel_simdasi ENABLE ROW LEVEL SECURITY;

--
-- Name: bps_variable_mappings; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.bps_variable_mappings ENABLE ROW LEVEL SECURITY;

--
-- Name: bps_variables; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.bps_variables ENABLE ROW LEVEL SECURITY;

--
-- Name: bps_verifications; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.bps_verifications ENABLE ROW LEVEL SECURITY;

--
-- Name: categories; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.categories ENABLE ROW LEVEL SECURITY;

--
-- Name: data_record_conflicts; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.data_record_conflicts ENABLE ROW LEVEL SECURITY;

--
-- Name: data_records; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.data_records ENABLE ROW LEVEL SECURITY;

--
-- Name: data_verifikasi_log; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.data_verifikasi_log ENABLE ROW LEVEL SECURITY;

--
-- Name: dataset_indicators; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.dataset_indicators ENABLE ROW LEVEL SECURITY;

--
-- Name: dataset_insights; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.dataset_insights ENABLE ROW LEVEL SECURITY;

--
-- Name: dataset_metadata_sdi; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.dataset_metadata_sdi ENABLE ROW LEVEL SECURITY;

--
-- Name: dataset_region_mappings; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.dataset_region_mappings ENABLE ROW LEVEL SECURITY;

--
-- Name: dataset_resources; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.dataset_resources ENABLE ROW LEVEL SECURITY;

--
-- Name: datasets; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.datasets ENABLE ROW LEVEL SECURITY;

--
-- Name: directory_items; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.directory_items ENABLE ROW LEVEL SECURITY;

--
-- Name: harvest_resources; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.harvest_resources ENABLE ROW LEVEL SECURITY;

--
-- Name: harvest_runs; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.harvest_runs ENABLE ROW LEVEL SECURITY;

--
-- Name: harvest_staging; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.harvest_staging ENABLE ROW LEVEL SECURITY;

--
-- Name: import_logs; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.import_logs ENABLE ROW LEVEL SECURITY;

--
-- Name: indicator_aliases; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.indicator_aliases ENABLE ROW LEVEL SECURITY;

--
-- Name: indicator_categories; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.indicator_categories ENABLE ROW LEVEL SECURITY;

--
-- Name: indicator_quality; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.indicator_quality ENABLE ROW LEVEL SECURITY;

--
-- Name: indicator_sources; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.indicator_sources ENABLE ROW LEVEL SECURITY;

--
-- Name: indicator_targets; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.indicator_targets ENABLE ROW LEVEL SECURITY;

--
-- Name: indicators; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.indicators ENABLE ROW LEVEL SECURITY;

--
-- Name: jadwal_rilis_opd; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.jadwal_rilis_opd ENABLE ROW LEVEL SECURITY;

--
-- Name: login_attempts; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.login_attempts ENABLE ROW LEVEL SECURITY;

--
-- Name: narasi_versi; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.narasi_versi ENABLE ROW LEVEL SECURITY;

--
-- Name: officer_profiles; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.officer_profiles ENABLE ROW LEVEL SECURITY;

--
-- Name: organizations; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.organizations ENABLE ROW LEVEL SECURITY;

--
-- Name: promotion_tickets; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.promotion_tickets ENABLE ROW LEVEL SECURITY;

--
-- Name: record_revisions; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.record_revisions ENABLE ROW LEVEL SECURITY;

--
-- Name: region_aliases; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.region_aliases ENABLE ROW LEVEL SECURITY;

--
-- Name: regions; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.regions ENABLE ROW LEVEL SECURITY;

--
-- Name: sakip_theme_taggings; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.sakip_theme_taggings ENABLE ROW LEVEL SECURITY;

--
-- Name: simdasi_data; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.simdasi_data ENABLE ROW LEVEL SECURITY;

--
-- Name: source_mappings; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.source_mappings ENABLE ROW LEVEL SECURITY;

--
-- Name: spatial_layers; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.spatial_layers ENABLE ROW LEVEL SECURITY;

--
-- Name: topics; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.topics ENABLE ROW LEVEL SECURITY;

--
-- PostgreSQL database dump complete
--

\unrestrict MifAdaUcEK128DslqU5c2rYHtkNJYuRILfKle0GnUlFJ1oz8tet2EY1HA6qYc7J

