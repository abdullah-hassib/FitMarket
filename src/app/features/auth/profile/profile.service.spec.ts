import { provideHttpClient } from '@angular/common/http';
import { HttpTestingController, provideHttpClientTesting } from '@angular/common/http/testing';
import { TestBed } from '@angular/core/testing';
import { ProfileService } from './profile.service';

describe('ProfileService (HTTP API mode)', () => {
  let service: ProfileService;
  let httpMock: HttpTestingController;

  beforeEach(() => {
    TestBed.configureTestingModule({
      providers: [
        provideHttpClient(),
        provideHttpClientTesting(),
      ],
    });
    service = TestBed.inject(ProfileService);
    httpMock = TestBed.inject(HttpTestingController);
  });

  afterEach(() => {
    httpMock.verify();
  });

  it('retrieves, creates, updates, and deletes via REST endpoints', async () => {
    const sample = {
      id: 1,
      userId: 3,
      name: 'Trainee One',
      email: 'trainee@fitmarket.test',
      phone: '01001234567',
      bio: 'Runner',
      fitnessGoal: '10k',
      profilePicture: '',
      preferences: ['Protein'],
      updatedAt: '2026-11-27T10:00:00Z',
    };

    const getPromise = service.getProfile(3);
    httpMock.expectOne('/api/profiles/3').flush(sample);
    expect((await getPromise).name).toBe('Trainee One');

    const createPromise = service.createProfile(3, {
      name: 'Trainee One',
      email: 'trainee@fitmarket.test',
      phone: '01001234567',
      bio: 'Runner',
      fitnessGoal: '10k',
      profilePicture: '',
      preferences: ['Protein'],
    });
    httpMock.expectOne("/sanctum/csrf-cookie").flush(null);
    await Promise.resolve();
    const createReq = httpMock.expectOne('/api/profiles');
    expect(createReq.request.method).toBe('POST');
    createReq.flush(sample);
    expect((await createPromise).userId).toBe(3);

    const updatePromise = service.updateProfile(3, {
      name: 'Trainee Updated',
      email: 'trainee@fitmarket.test',
      phone: '01001234567',
      bio: 'Sprinter',
      fitnessGoal: '5k',
      profilePicture: '',
      preferences: ['Weights'],
    });
    httpMock.expectOne("/sanctum/csrf-cookie").flush(null);
    await Promise.resolve();
    const updateReq = httpMock.expectOne('/api/profiles/3');
    expect(updateReq.request.method).toBe('PUT');
    updateReq.flush({ ...sample, name: 'Trainee Updated' });
    expect((await updatePromise).name).toBe('Trainee Updated');

    const deletePromise = service.deleteProfile(3);
    httpMock.expectOne("/sanctum/csrf-cookie").flush(null);
    await Promise.resolve();
    const deleteReq = httpMock.expectOne('/api/profiles/3');
    expect(deleteReq.request.method).toBe('DELETE');
    deleteReq.flush(null);
    await deletePromise;
  });

});
