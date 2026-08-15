import { z } from 'zod';
import type { FormField } from '../types/form-builder.types';

const phonePatterns: Record<string, RegExp> = {
  TN: /^(?:\+216)?[24579]\d{7}$/,
  FR: /^(?:(?:\+33|0)[1-9])(?:[\s.-]?\d{2}){4}$/,
  US: /^(?:\+1)?[\s.-]?\(?[2-9]\d{2}\)?[\s.-]?[2-9]\d{2}[\s.-]?\d{4}$/,
};

export const generateFieldSchema = (field: FormField) => {
  let schema: z.ZodTypeAny = z.string();

  // Basic Type Handling
  switch (field.type) {
    case 'email':
      schema = z.string().email('Please enter a valid email address');
      break;
    case 'number':
      schema = z.preprocess(
        (val) => (val === '' || val === null || val === undefined ? undefined : Number(val)),
        z.number({ message: 'Please enter a valid number' })
      );
      break;
    case 'checkbox':
      schema = z.array(z.string());
      break;
    case 'file':
      schema = z.any(); // We'll add custom refinements for files
      break;
    case 'date':
      schema = z.string().min(1, 'Date is required');
      break;
    default:
      schema = z.string();
  }

  // Required check
  if (field.is_required) {
    if (field.type === 'checkbox') {
      schema = (schema as z.ZodArray<any>).min(1, 'Please select at least one option');
    } else if (field.type === 'number') {
       // handled by preprocess + z.number()
    } else if (field.type === 'file') {
       schema = (schema as z.ZodAny).refine((files) => {
         if (!files) return false;
         if (Array.isArray(files)) return files.length > 0;
         if (files instanceof FileList) return files.length > 0;
         return !!files;
       }, 'File is required');
    } else {
      schema = (schema as z.ZodString).min(1, 'This field is required');
    }
  } else {
    // Make optional
    if (field.type === 'number') {
      schema = z.preprocess(
        (val) => (val === '' || val === null || val === undefined ? undefined : Number(val)),
        z.number().optional()
      );
    } else if (field.type === 'file') {
      schema = schema.optional().nullable();
    } else {
      schema = schema.optional().or(z.literal('')).nullable();
    }
  }

  // Validation Rules
  const rules = field.validation_rules || {};

  if (field.type === 'email' && Array.isArray(rules.allowed_domains) && rules.allowed_domains.length > 0) {
    const allowedDomains = rules.allowed_domains.map((domain: string) => String(domain).replace(/^@/, '').toLowerCase());

    schema = schema.refine((value) => {
      if (value === '' || value === null || value === undefined) return true;
      const emailDomain = String(value).split('@').pop()?.toLowerCase();
      return !!emailDomain && allowedDomains.includes(emailDomain);
    }, `Email domain must be one of: ${allowedDomains.join(', ')}`);
  }

  if (['text', 'textarea', 'phone', 'password'].includes(field.type)) {
    if (rules.min_length) {
      schema = schema.refine((value) => {
        if (value === '' || value === null || value === undefined) return true;
        return String(value).length >= Number(rules.min_length);
      }, `Minimum ${rules.min_length} characters`);
    }

    if (rules.max_length) {
      schema = schema.refine((value) => {
        if (value === '' || value === null || value === undefined) return true;
        return String(value).length <= Number(rules.max_length);
      }, `Maximum ${rules.max_length} characters`);
    }

    if (rules.pattern) {
      try {
        const pattern = new RegExp(rules.pattern);
        schema = schema.refine((value) => {
          if (value === '' || value === null || value === undefined) return true;
          return pattern.test(String(value));
        }, 'Invalid format');
      } catch (e) {
        console.error('Invalid regex pattern', rules.pattern);
      }
    }

    if (['text', 'textarea'].includes(field.type) && Array.isArray(rules.forbidden_words) && rules.forbidden_words.length > 0) {
      schema = schema.refine((value) => {
        if (value === '' || value === null || value === undefined) return true;
        const lowerValue = String(value).toLowerCase();
        return !rules.forbidden_words.some((word: string) => lowerValue.includes(String(word).toLowerCase()));
      }, 'This field contains a forbidden word');
    }

    if (field.type === 'phone' && rules.phone_country_format && phonePatterns[rules.phone_country_format]) {
      const pattern = phonePatterns[rules.phone_country_format];

      schema = schema.refine((value) => {
        if (value === '' || value === null || value === undefined) return true;
        const stringValue = String(value);
        const normalizedPhone = stringValue.replace(/[\s().-]/g, '');
        return pattern.test(stringValue) || pattern.test(normalizedPhone);
      }, 'Please enter a valid phone number for the selected country');
    }
  }

  if (field.type === 'number') {
    let numSchema = schema as z.ZodNumber;
    if (rules.min !== undefined && rules.min !== null) numSchema = numSchema.min(Number(rules.min));
    if (rules.max !== undefined && rules.max !== null) numSchema = numSchema.max(Number(rules.max));
    if (rules.step && rules.step !== 'any') {
       const step = Number(rules.step);
       numSchema = numSchema.step(step, `Value must be a multiple of ${step}`);
    }
    schema = numSchema;
  }

  if (field.type === 'file') {
    schema = (schema as z.ZodAny).refine((files) => {
      if (!files) return true; // Handled by required check
      const fileList = Array.isArray(files) ? files : (files instanceof FileList ? Array.from(files) : [files]);
      
      // Size check
      if (rules.max_size_mb) {
        const maxBytes = rules.max_size_mb * 1024 * 1024;
        const oversized = fileList.some((f: any) => f.size > maxBytes);
        if (oversized) return false;
      }
      return true;
    }, `File size exceeds ${rules.max_size_mb}MB limit`);

    schema = (schema as z.ZodAny).refine((files) => {
      if (!files) return true;
      const fileList = Array.isArray(files) ? files : (files instanceof FileList ? Array.from(files) : [files]);

      // MIME check
      if (rules.allowed_types && rules.allowed_types.length > 0 && !rules.allowed_types.includes('*')) {
        const allowed = rules.allowed_types as string[];
        const invalid = fileList.some((f: any) => {
          const type = f.type;
          const ext = '.' + f.name.split('.').pop().toLowerCase();
          return !allowed.some(a => {
            if (a.endsWith('/*')) return type.startsWith(a.replace('/*', ''));
            if (a.startsWith('.')) return ext === a.toLowerCase();
            return type === a;
          });
        });
        if (invalid) return false;
      }
      return true;
    }, 'Invalid file type');
  }

  return schema;
};

export const generateFormSchema = (fields: FormField[]) => {
  const shape: Record<string, z.ZodTypeAny> = {};
  fields.forEach((field) => {
    if (['button', 'submit', 'divider'].includes(field.type)) {
      return;
    }

    if (field.id !== undefined) {
      shape[String(field.id)] = generateFieldSchema(field);
    }
  });
  return z.object(shape);
};
