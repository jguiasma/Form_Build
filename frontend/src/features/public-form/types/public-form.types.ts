import type { FormField, FormSchema } from "../../form-editor/types/form-builder.types";

export type PublicFormSchema = FormSchema;
export type PublicFormField = FormField;

export type PublicFormValues = Record<string | number, any>;
export type PublicFormErrors = Record<string | number, string>;

export type StartFormPayload = {
  form_version_id?: number | string;
  biometric_verification_token?: string;
  reader_email?: string;
};

export type BiometricVerifyResponse = {
  success: boolean;
  message: string;
  biometric_verification_token: string;
  distance: number;
  enrolled: boolean;
};

export type BiometricLinkPayload = {
  email: string;
  name?: string;
  action: "signin" | "signup";
  biometric_consent?: boolean;
};

export type BiometricLinkResponse = {
  success: boolean;
  message: string;
  biometric_access_token?: string;
  biometric_verification_token?: string;
};

export type BiometricStatusResponse = {
  blocked: boolean;
  blocked_until?: string | null;
  message?: string | null;
};

export type StartFormResponse = {
  response_id: number;
};

export type SaveAnswer = {
  field_id: string | number | undefined;
  value: string;
};

export type SaveAnswersPayload = {
  response_id: number;
  answers: SaveAnswer[];
};

export type SubmitFormPayload = {
  response_id: number;
  fields: Record<string | number, any>;
};
