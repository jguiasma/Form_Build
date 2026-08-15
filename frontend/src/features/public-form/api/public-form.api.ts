import api from "../../../shared/api/api";
import type {
  BiometricLinkPayload,
  BiometricLinkResponse,
  BiometricStatusResponse,
  BiometricVerifyResponse,
  PublicFormSchema,
  SaveAnswersPayload,
  StartFormPayload,
  StartFormResponse,
  SubmitFormPayload,
} from "../types/public-form.types";

export const publicFormApi = {
  getPublicForm: async (uuid: string): Promise<PublicFormSchema> => {
    const { data } = await api.get(`/forms/${uuid}`);
    return data.data;
  },

  startForm: async (
    formId: number | string,
    payload: StartFormPayload
  ): Promise<StartFormResponse> => {
    const { data } = await api.post(`/forms/${formId}/start`, payload);
    return data;
  },

  verifyBiometrics: async (
    formId: number | string,
    descriptor: number[],
    biometricAccessToken?: string | null,
    livenessPassed = false
  ): Promise<BiometricVerifyResponse> => {
    const { data } = await api.post(`/forms/${formId}/biometrics/verify`, {
      descriptor,
      biometric_access_token: biometricAccessToken || undefined,
      liveness_passed: livenessPassed,
    });

    return data;
  },

  sendBiometricLink: async (
    formId: number | string,
    payload: BiometricLinkPayload
  ): Promise<BiometricLinkResponse> => {
    const { data } = await api.post(`/forms/${formId}/biometric-link`, payload);
    return data;
  },

  getBiometricStatus: async (
    formId: number | string,
    biometricAccessToken?: string | null
  ): Promise<BiometricStatusResponse> => {
    const { data } = await api.get(`/forms/${formId}/biometrics/status`, {
      params: {
        biometric_access_token: biometricAccessToken,
      },
    });

    return data;
  },

  saveAnswers: async (
    formId: number | string,
    stepId: number | string,
    payload: SaveAnswersPayload
  ) => {
    const { data } = await api.post(`/forms/${formId}/steps/${stepId}/answers`, payload);
    return data;
  },

  submitFormResponse: async (formId: number | string, payload: SubmitFormPayload) => {
    const hasFiles = Object.values(payload.fields).some(
      (value) => value instanceof File || (Array.isArray(value) && value.some((item) => item instanceof File))
    );

    if (!hasFiles) {
      const { data } = await api.post(`/forms/${formId}/submit`, payload);
      return data;
    }

    const formData = new FormData();
    formData.append("response_id", String(payload.response_id));

    Object.entries(payload.fields).forEach(([fieldId, value]) => {
      if (Array.isArray(value)) {
        value.forEach((file) => formData.append(`fields[${fieldId}][]`, file));
        return;
      }

      formData.append(`fields[${fieldId}]`, value);
    });

    const { data } = await api.post(`/forms/${formId}/submit`, formData);
    return data;
  },
};
