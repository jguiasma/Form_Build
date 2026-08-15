export interface FieldOption {
  id?: number | string;
  field_id?: number | string;
  label: string;
  value: string;
  option_order: number;
}

export interface FormField {
  id?: number | string;
  step_id?: number | string;
  label: string;
  type: string;
  placeholder?: string | null;
  default_value?: string | null;
  description?: string | null;
  custom_error_message?: string | null;
  is_required: boolean;
  validation_rules?: any;
  field_order: number;
  column_index?: number;
  column_span?: number;
  options?: FieldOption[];
}

export interface FormStep {
  id?: number | string;
  form_id?: number | string;
  title: string;
  description?: string | null;
  step_order: number;
  is_required?: boolean;
  fields: FormField[];
}

export interface FormVersion {
  id: number | string;
  version: string;
  share_link?: string | null;
  created_at: string;
}
//When backend returns a form, it should look like FormSchema.
//When frontend saves the form, it sends a FormSchema.

export interface FormSchema {
  id?: number | string; //internal database id
  uuid?: string; //public/share identifier
  form_type_id?: number | string;
  type?: FormType | null;
  form_version_id?: number | string;
  version?: string;
  title: string;
  description?: string | null;
  status?: string;
  steps: FormStep[];
  versions?: FormVersion[];
}

export interface FormType {
  id: number | string;
  slug?: string | null;
  name: string;
  description: string;
  is_active: boolean;
}
