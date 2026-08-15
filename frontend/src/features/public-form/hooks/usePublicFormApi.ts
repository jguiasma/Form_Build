import { useMutation, useQuery } from "@tanstack/react-query";
import { publicFormApi } from "../api/public-form.api";
import type {
  BiometricLinkPayload,
  SaveAnswersPayload,
  StartFormPayload,
  SubmitFormPayload,
} from "../types/public-form.types";

export const useGetPublicForm = (uuid: string) => {
  return useQuery({
    queryKey: ["public-form", uuid],
    queryFn: () => publicFormApi.getPublicForm(uuid),
    enabled: !!uuid,
  });
};

export const useVerifyBiometrics = (formId: number | string) => {
  return useMutation({
    mutationFn: ({
      descriptor,
      biometricAccessToken,
      livenessPassed,
    }: {
      descriptor: number[];
      biometricAccessToken?: string | null;
      livenessPassed?: boolean;
    }) => publicFormApi.verifyBiometrics(formId, descriptor, biometricAccessToken, livenessPassed),
  });
};

export const useBiometricStatus = (
  formId: number | string,
  biometricAccessToken?: string | null
) => {
  return useQuery({
    queryKey: ["biometric-status", formId, biometricAccessToken],
    queryFn: () => publicFormApi.getBiometricStatus(formId, biometricAccessToken),
    enabled: !!formId && !!biometricAccessToken,
    retry: false,
  });
};

export const useSendBiometricLink = (formId: number | string) => {
  return useMutation({
    mutationFn: (payload: BiometricLinkPayload) => publicFormApi.sendBiometricLink(formId, payload),
  });
};

export const useStartForm = (formId: number | string) => {
  return useMutation({
    mutationFn: (payload: StartFormPayload) => publicFormApi.startForm(formId, payload),
  });
};

export const useSaveAnswers = (formId: number | string, stepId: number | string) => {
  return useMutation({
    mutationFn: (payload: SaveAnswersPayload) =>
      publicFormApi.saveAnswers(formId, stepId, payload),
  });
};

export const useSubmitFormResponse = (formId: number | string) => {
  return useMutation({
    mutationFn: (payload: SubmitFormPayload) => publicFormApi.submitFormResponse(formId, payload),
  });
};
