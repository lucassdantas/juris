/** Mirrors the LegalCase-related API Resources under app/Http/Resources. */

import { CalendarEvent, DeadlineBadgeData } from '@/types/calendar';
import { Person } from '@/types/person';

export type CaseStatus = 'active' | 'suspended' | 'archived';
export type CasePhase = 'pre_litigation' | 'initial' | 'discovery' | 'judgment' | 'appeal' | 'execution';
export type CaseArea = 'civil' | 'labor' | 'family' | 'tax' | 'criminal' | 'other';
export type CasePartyRole = 'plaintiff' | 'defendant' | 'client' | 'opposing_counsel' | 'expert' | 'witness' | 'other';
export type MovementSource = 'manual' | 'court_api';

export interface Option<T extends string = string> {
    value: T;
    label: string;
}

export interface TeamMember {
    id: number;
    uuid: string;
    name: string;
    oab_number: string | null;
    title: string | null;
}

/** State passed to DeadlineBadge; null renders the neutral "— sem prazo". */
export type DeadlineState = 'danger' | 'warning' | 'ok' | null;

export interface LegalCaseListItem {
    uuid: string;
    title: string;
    cnj_formatted: string | null;
    status: CaseStatus;
    status_label: string;
    phase: CasePhase;
    phase_label: string;
    area: CaseArea;
    area_label: string;
    client: { uuid: string; short_name: string };
    responsible: { uuid: string; name: string } | null;
    next_deadline: DeadlineBadgeData | null;
}

export interface CaseParty {
    id: number;
    role: CasePartyRole;
    role_label: string;
    is_client: boolean;
    note: string | null;
    person: { uuid: string; short_name: string; document_formatted: string | null };
}

export interface CaseMovement {
    id: number;
    occurred_on: string;
    title: string;
    description: string | null;
    source: MovementSource;
    source_label: string;
    author: string | null;
}

export interface LegalCase {
    uuid: string;
    title: string;
    cnj_number: string | null;
    cnj_formatted: string | null;
    status: CaseStatus;
    status_label: string;
    phase: CasePhase;
    phase_label: string;
    area: CaseArea;
    area_label: string;
    area_detail: string | null;
    court: string | null;
    claim_amount_cents: number | null;
    description: string | null;
    monitoring_enabled: boolean;
    client: Person;
    responsible: TeamMember | null;
    parties: CaseParty[];
    movements: CaseMovement[];
    events: CalendarEvent[];
    next_deadline: DeadlineBadgeData | null;
}

export interface LegalCaseFormOptions {
    statuses: Option<CaseStatus>[];
    phases: Option<CasePhase>[];
    areas: Option<CaseArea>[];
    clients: Person[];
    team_members: TeamMember[];
    party_roles: Option<CasePartyRole>[];
}
