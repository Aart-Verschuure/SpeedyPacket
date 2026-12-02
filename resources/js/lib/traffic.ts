export type IncidentType =
    | 'File'
    | 'Ongeval'
    | 'Obstakel'
    | 'Afsluiting'
    | 'Wegwerkzaamheden';

export type Incident = {
    type: IncidentType;
    description: string;
    delay_minutes: number | null;
    length_km: number | null;
    until: string | null;
    lat: number;
    lon: number;
};

// Kleur per soort melding, voor de stippen op de kaart en de legenda.
export const incidentColors: Record<IncidentType, string> = {
    File: '#dc4a26',
    Ongeval: '#ff0000',
    Obstakel: '#ff6a00',
    Afsluiting: '#d2d906',
    Wegwerkzaamheden: '#d9ab06',
};
